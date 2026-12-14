<?php
$scriptDir   = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl     = ($scriptDir !== '/' && $scriptDir !== '.') ? rtrim($scriptDir, '/') : '';
$isEdit      = $song !== null;
$actionUrl   = $isEdit ? $baseUrl . '/songs/update/' . $song['id'] : $baseUrl . '/songs/store';
$selectedIds    = array_map('intval', $song['author_ids'] ?? []);
$selectedTagIds = array_map('intval', $song['tag_ids'] ?? []);
$isAdmin          = \App\Core\Auth::hasRole(['Administrador']);
$canEditRole      = \App\Core\Auth::hasRole(['Administrador', 'Editor']);
$currentUserId    = \App\Core\Auth::id();
$isOwner          = $isEdit && $currentUserId !== null && (int) ($song['usuario_cre'] ?? 0) === $currentUserId;
$isDraft          = $isEdit && (int) ($song['borrador'] ?? 0) === 1;
$canToggleVisible = !$isEdit || $isAdmin || $isOwner;
$canDelete        = $isEdit && $canEditRole && ($isAdmin || $isOwner || (int) ($song['eliminable'] ?? 0) === 1);
$currentToneId     = (int) ($song['id_tono'] ?? 0);
$currentLanguageId = (int) ($song['id_idioma'] ?? ($defaultLanguageId ?? 0));
$maxChars        = (int) ($maxCharsPerLine ?? 45);
$projectorConfig = $projectorConfig ?? [
    'bg_color'     => '#0f172a',
    'text_color'   => '#f8fafc',
    'accent_color' => '#fbbf24',
    'font_size'    => 68,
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
    if ($isDraft) {
        $breadcrumbs[] = ['label' => 'Borradores', 'url' => $baseUrl . '/songs?borradores=1'];
    }
    $breadcrumbs[] = [
        'label' => $formatSongTitle((string) ($song['titulo'] ?? 'Canción')),
        'url'   => $baseUrl . '/songs/slides/' . (int) $song['id'],
    ];
    $breadcrumbs[] = ['label' => 'Editar', 'url' => null];
} else {
    $breadcrumbs[] = ['label' => 'Nueva Canción', 'url' => null];
}
$backUrl   = $baseUrl . ($isDraft ? '/songs?borradores=1' : '/songs');
$backTitle = 'Volver';
ob_start();
?>

<?php
$draftOwnerName  = trim((string) ($song['creado_por_nombre'] ?? ''));
$draftOwnerUser  = trim((string) ($song['creado_por_usuario'] ?? ''));
$draftOwnerLabel = $draftOwnerName !== ''
    ? ($draftOwnerUser !== '' ? "{$draftOwnerName} (@{$draftOwnerUser})" : $draftOwnerName)
    : ($draftOwnerUser !== '' ? "@{$draftOwnerUser}" : '');
?>
<div class="hm-page-header">
    <div>
        <h1 class="hm-page-title d-flex flex-wrap align-items-center gap-2">
            <span>
                <i class="bi <?= $isEdit ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-2 text-primary"></i><?= $isEdit ? 'Editar Canción' : 'Nueva Canción' ?>
            </span>
            <?php if ($isDraft): ?>
                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-medium" style="font-size: 0.72rem;">
                    <i class="bi bi-file-earmark-text me-1"></i>Borrador
                </span>
                <?php if ($isAdmin && $draftOwnerLabel !== ''): ?>
                    <span class="badge rounded-pill bg-body-tertiary text-body-secondary border fw-normal" style="font-size: 0.72rem;" title="Propietario del borrador">
                        <i class="bi bi-person me-1"></i><?= htmlspecialchars($draftOwnerLabel, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </h1>
    </div>
    <div class="d-flex align-items-center gap-1">
        <button type="button"
                id="btnOpenFormatGuide"
                class="hm-back-btn"
                data-bs-toggle="modal"
                data-bs-target="#songFormatGuideModal"
                title="Instrucciones de formato"
                aria-label="Instrucciones de formato">
            <i class="bi bi-question-circle"></i>
        </button>
        <?php if ($isEdit): ?>
            <button type="button"
                    id="btnToggleSongFavorite"
                    class="hm-back-btn <?= !empty($isFavorite) ? 'is-favorite' : '' ?>"
                    data-song-id="<?= (int) $song['id'] ?>"
                    aria-pressed="<?= !empty($isFavorite) ? 'true' : 'false' ?>"
                    title="<?= !empty($isFavorite) ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>"
                    aria-label="<?= !empty($isFavorite) ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>">
                <i class="bi <?= !empty($isFavorite) ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small">
        <i class="bi bi-exclamation-triangle me-1"></i>
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<form id="songForm" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" enctype="multipart/form-data">
    <?= \App\Core\Csrf::field() ?>
    <div class="row g-4">
        <!-- Fila superior completa: Identificación de la Canción -->
        <div class="col-12">
            <div class="card">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-music-note-beamed me-2 text-primary"></i>Identificación de la Canción</span>
                    <?php if ($isEdit && !empty($isSuperAdmin) && empty($activeChurchId) && !empty($song['iglesia_nombre'])): ?>
                        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-normal">
                            <i class="bi bi-buildings me-1"></i><?= htmlspecialchars((string) $song['iglesia_nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php $showChurchPicker = !$isEdit && !empty($isSuperAdmin) && empty($activeChurchId); ?>
                    <?php if (!$showChurchPicker): ?>
                        <input type="hidden" id="song_id_iglesia" name="id_iglesia" value="<?= (int) ($isEdit ? ($song['id_iglesia'] ?? 0) : ($activeChurchId ?? 0)) ?>">
                    <?php endif; ?>
                    <div class="row g-3">
                        <div class="<?= $showChurchPicker ? 'col-md-5' : 'col-md-8' ?>">
                            <label for="titulo" class="form-label small fw-semibold">Título *</label>
                            <input type="text" class="form-control" id="titulo" name="titulo"
                                   maxlength="200" required placeholder="Ej: ¡Cuán grande es Él!"
                                   value="<?= htmlspecialchars($isEdit ? $formatSongTitle((string) ($song['titulo'] ?? '')) : '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <?php if ($showChurchPicker): ?>
                            <div class="col-md-4">
                                <label for="song_id_iglesia" class="form-label small fw-semibold">Iglesia *</label>
                                <select class="form-select" id="song_id_iglesia" name="id_iglesia" required>
                                    <option value="">— Seleccionar iglesia —</option>
                                    <?php foreach (($churches ?? []) as $ch): ?>
                                        <option value="<?= (int) $ch['id'] ?>"><?= htmlspecialchars((string) $ch['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="<?= $showChurchPicker ? 'col-md-3' : 'col-md-4' ?>">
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
        </div>

        <!-- Barra de herramientas flotante transparente compartida para Letra y Vista Previa -->
        <div id="formatToolbarCol" class="col-12 mt-4 pt-1" style="margin-bottom: -0.75rem;">
            <div class="hm-editor-toolbar d-flex flex-wrap align-items-center justify-content-end gap-1" role="toolbar" aria-label="Herramientas de formato">
                <button type="button" id="btnOpenLyricsImporter" class="hm-toolbar-pill" data-bs-toggle="modal" data-bs-target="#lyricsImporterModal"
                        title="Importar y formatear letra desde texto plano o archivo .txt" aria-label="Importar letra">
                    <i class="bi bi-file-earmark-arrow-up"></i><span class="d-none d-md-inline">Importar letra</span>
                </button>
                <button type="button" id="btnMarkTitle" class="hm-toolbar-pill" data-format-action="title"
                        title="Título: envuelve la selección entre corchetes" aria-label="Título">
                    <i class="bi bi-type-h2"></i><span class="d-none d-md-inline">Título</span>
                </button>
                <button type="button" id="btnMarkRepeat" class="hm-toolbar-pill" data-format-action="repeat"
                        title="Repetir: agrega un slash por lado a la selección" aria-label="Repetir">
                    <i class="bi bi-slash-lg"></i><span class="d-none d-md-inline">Repetir</span>
                </button>
                <button type="button" id="btnUnmarkRepeat" class="hm-toolbar-pill" data-format-action="unrepeat"
                        title="Quitar repetición: quita un slash por lado a la selección" aria-label="Quitar repetición">
                    <i class="bi bi-dash-circle"></i><span class="d-none d-md-inline">Quitar repetición</span>
                </button>
                <button type="button" id="btnLowercaseSelection" class="hm-toolbar-pill" data-format-action="lowercase"
                        title="Transformar a minúscula el texto seleccionado" aria-label="Transformar a minúscula">
                    <i class="bi bi-type"></i><span class="d-none d-md-inline">Transformar a minúscula</span>
                </button>
            </div>
        </div>

        <!-- Columna izquierda: Letra o Constructor de Mix -->
        <div id="editorMainCol" class="col-lg-8 hm-editor-main-col">
            <!-- Tarjeta: Letra (visible solo cuando NO es Mix) -->
            <div id="lyricsCard" class="card h-100">
                <div class="card-header fw-semibold d-flex align-items-center">
                    <i class="bi bi-file-earmark-text me-2 text-primary"></i>Letra y Estructura de Diapositivas
                </div>
                <div class="card-body d-flex flex-column">
                    <textarea class="form-control font-monospace flex-grow-1" id="contenido" name="contenido"
                              rows="28" aria-label="Contenido de la canción"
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
            <div id="mixBuilderCard" class="card h-100 d-none">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-collection-play me-2 text-warning"></i>Alabanzas del Mix</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        <span id="mixCountBadge">0</span> alabanzas
                    </span>
                </div>
                <div class="card-body d-flex flex-column">
                    <!-- Controles para agregar alabanza existente o nueva -->
                    <div class="hm-surface-box mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label for="mixSongSearch" class="form-label small fw-semibold mb-0">Agregar alabanza existente</label>
                            <button type="button" id="btnAddCustomMixSong" class="btn btn-outline-primary btn-sm text-nowrap">
                                <i class="bi bi-file-earmark-plus me-1"></i>Alabanza nueva
                            </button>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <div>
                                <div class="input-group input-group-sm">
                                    <select id="mixSongSearchField" class="form-select flex-grow-0" style="width: auto;" aria-label="Campo de búsqueda" title="Filtrar búsqueda por campo">
                                        <option value="" selected>Todos</option>
                                        <option value="code">Código</option>
                                        <option value="title">Título</option>
                                        <option value="tone">Tono</option>
                                        <option value="author">Autor</option>
                                        <option value="topic">Tópico</option>
                                        <option value="type">Tipo</option>
                                        <option value="content">Contenido</option>
                                    </select>
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input type="search" id="mixSongSearch" class="form-control" placeholder="Buscar por código, título, tono, autor, tópico o tipo..." autocomplete="off" aria-label="Buscar alabanza existente">
                                    <select id="mixSongSearchValueSelect" class="form-select d-none" aria-label="Filtrar por opción"></select>
                                </div>
                                <p id="mixSearchContentStatus" class="small text-muted mt-1 mb-0 d-none"></p>
                            </div>
                            <div class="input-group input-group-sm">
                                <select id="mixSongSelector" class="form-select form-select-sm" aria-label="Seleccionar alabanza existente">
                                    <option value="">Selecciona una alabanza...</option>
                                    <?php foreach ($groupedSongs as $letter => $songsInGroup): ?>
                                        <optgroup label="<?= htmlspecialchars($letter === '#' ? 'Otros' : 'Letra ' . $letter, ENT_QUOTES, 'UTF-8') ?>">
                                            <?php foreach ($songsInGroup as $item): ?>
                                                <?php $displayTitle = $formatSongTitle((string) $item['titulo']); ?>
                                                <option value="<?= (int) $item['id'] ?>"
                                                        data-codigo="<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-titulo="<?= htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') ?>"
                                                        data-tono="<?= htmlspecialchars($item['tono'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                        data-autores="<?= htmlspecialchars((string) ($item['autores'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                        data-tags-list="<?= htmlspecialchars((string) ($item['tags_list'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                        data-tipo="<?= htmlspecialchars((string) ($item['tipo_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                                    [<?= htmlspecialchars($item['codigo'], ENT_QUOTES, 'UTF-8') ?>]
                                                    <?= htmlspecialchars($displayTitle, ENT_QUOTES, 'UTF-8') ?>
                                                    <?= !empty($item['tono']) ? ' (' . htmlspecialchars($item['tono'], ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" id="btnAddMixSong" class="btn btn-warning btn-sm text-nowrap">
                                    <i class="bi bi-plus-lg me-1"></i>Agregar
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Lista editable y reordenable de alabanzas del Mix -->
                    <div id="mixList" class="d-flex flex-column gap-3"></div>
                </div>
            </div>
        </div>

        <!-- Columna derecha: Vista previa automática de diapositivas en vivo (solo escritorio) -->
        <div id="liveSlidesCol" class="col-lg-4 hm-editor-preview-col d-none d-lg-block">
            <div id="liveSlidesPreviewCard" class="card h-100 d-flex flex-column">
                <div class="card-header fw-semibold d-flex justify-content-between align-items-center gap-2 flex-shrink-0">
                    <span class="text-truncate"><i class="bi bi-easel me-2 text-primary"></i>Vista Previa</span>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <span id="previewSlidesCount" class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">0</span>
                        <button type="button"
                                id="btnAddPreviewSlide"
                                class="hm-mini-round d-none d-lg-inline-flex"
                                style="margin: -3px 0;"
                                title="Agregar diapositiva en blanco"
                                aria-label="Agregar diapositiva en blanco">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="hm-live-slides-wrap">
                    <div id="liveSlidesGrid" class="hm-live-slides-grid"></div>
                </div>
            </div>
        </div>

        <!-- Fila inferior completa: Datos de la Canción (Tono, Himnario, Observaciones y Permisos) -->
        <div class="col-12">
            <div class="card">
                <div class="card-header fw-semibold">
                    <i class="bi bi-sliders me-2 text-primary"></i>Datos de la Canción
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6 col-sm-4 col-lg-2">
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
                            <label for="id_idioma" class="form-label small fw-semibold">Idioma *</label>
                            <select class="form-select" id="id_idioma" name="id_idioma" required>
                                <?php foreach ($languages ?? [] as $lang): ?>
                                    <?php
                                    $langId    = (int) ($lang['id'] ?? 0);
                                    $langName  = (string) ($lang['nombre'] ?? '');
                                    $isSelectedLang = $currentLanguageId > 0
                                        ? ($currentLanguageId === $langId)
                                        : (mb_strtolower(trim($langName), 'UTF-8') === 'español');
                                    ?>
                                    <option value="<?= $langId ?>" <?= $isSelectedLang ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($langName, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-sm-4 col-lg-2">
                            <label for="pagina" class="form-label small fw-semibold">
                                Página
                                <i class="bi bi-info-circle text-muted ms-1" role="button" tabindex="0"
                                   data-bs-toggle="tooltip" data-bs-placement="top"
                                   data-bs-title="Extraído desde el himnario físico"
                                   aria-label="Extraído desde el himnario físico"></i>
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
                                   data-bs-title="Extraído desde el himnario físico"
                                   aria-label="Extraído desde el himnario físico"></i>
                            </label>
                            <input type="number" class="form-control non-negative-int" id="numero" name="numero"
                                   min="0" step="1" inputmode="numeric"
                                   value="<?= htmlspecialchars((string) ($song['numero'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-lg-4">
                            <label for="obs" class="form-label small fw-semibold">Observaciones</label>
                            <input type="text" class="form-control" id="obs" name="obs" maxlength="200"
                                   value="<?= htmlspecialchars($song['obs'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-12">
                            <label for="video_url" class="form-label small fw-semibold">
                                <i class="bi bi-play-btn me-1 text-primary"></i>Video o audio (URL o ruta local)
                                <span class="text-muted fw-normal">(opcional)</span>
                            </label>
                            <input type="text" class="form-control" id="video_url" name="video_url" maxlength="500"
                                   placeholder="https://www.youtube.com/watch?v=... o enlace/ruta (.mp4, .webm, .mp3)"
                                   value="<?= htmlspecialchars((string) ($song['video_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-text small">
                                Solo se guarda el enlace o ruta (no se sube el archivo al servidor). Compatible con YouTube, Vimeo, enlaces directos (.mp4/.webm/.mp3) o ruta local del equipo.
                            </div>
                        </div>
                    </div>

                    <?php if (\App\Services\SongAudioService::isEnabled()): ?>
                    <?php
                    $existingAudioPath = trim((string) ($song['audio_path'] ?? ''));
                    $existingAudioUrl  = \App\Services\SongAudioService::resolvePublicUrl($existingAudioPath, $baseUrl);
                    $existingAudioSize = (int) ($song['audio_size'] ?? 0);
                    $audioUsageInfo    = is_array($audioUsage ?? null) ? $audioUsage : null;
                    ?>
                    <div class="row g-3 mt-1">
                        <div class="col-12">
                            <label for="audio_file" class="form-label small fw-semibold">
                                <i class="bi bi-volume-up me-1 text-primary"></i>Audio de referencia / pista
                                <span class="text-muted fw-normal">(opcional)</span>
                            </label>
                            <?php if ($existingAudioUrl !== ''): ?>
                                <div class="border rounded-3 p-2 px-3 mb-2 bg-body-tertiary d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="hm-audio-player flex-grow-1" data-hm-audio-player style="max-width: 520px;">
                                        <audio class="hm-audio-native" preload="metadata" src="<?= htmlspecialchars($existingAudioUrl, ENT_QUOTES, 'UTF-8') ?>"></audio>
                                        <button type="button" class="hm-audio-play-btn" tabindex="-1" aria-label="Reproducir audio" title="Reproducir">
                                            <i class="bi bi-play-fill" aria-hidden="true"></i>
                                        </button>
                                        <span class="hm-audio-time hm-audio-time-current">0:00</span>
                                        <div class="hm-audio-track" role="slider" aria-label="Progreso del audio" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                            <div class="hm-audio-track-rail">
                                                <div class="hm-audio-track-buffer"></div>
                                                <div class="hm-audio-track-fill"></div>
                                            </div>
                                            <div class="hm-audio-track-thumb"></div>
                                            <div class="hm-audio-track-tooltip" aria-hidden="true">0:00</div>
                                        </div>
                                        <span class="hm-audio-time hm-audio-time-duration">0:00</span>
                                        <div class="hm-audio-vol-wrap">
                                            <button type="button" class="hm-audio-vol-btn" tabindex="-1" aria-label="Silenciar" title="Silenciar">
                                                <i class="bi bi-volume-up-fill" aria-hidden="true"></i>
                                            </button>
                                            <div class="hm-audio-vol-popover">
                                                <div class="hm-audio-vol-track" aria-label="Volumen">
                                                    <div class="hm-audio-vol-rail">
                                                        <div class="hm-audio-vol-fill"></div>
                                                    </div>
                                                    <div class="hm-audio-vol-thumb"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php if ($existingAudioSize > 0): ?>
                                            <span class="hm-audio-size d-none d-sm-inline">
                                                <?= htmlspecialchars(\App\Services\SongAudioService::formatBytes($existingAudioSize), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-check form-switch mb-0 flex-shrink-0">
                                        <input class="form-check-input" type="checkbox" id="remove_audio" name="remove_audio" value="1">
                                        <label class="form-check-label small text-danger fw-medium" for="remove_audio">Quitar audio actual</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control form-control-sm" id="audio_file" name="audio_file"
                                   accept=".mp3,.m4a,.ogg,.wav,.webm,audio/mpeg,audio/mp4,audio/ogg,audio/wav,audio/webm">
                            <?php
                            $formAudioMaxBytes = $audioUsageInfo !== null
                                ? (int) ($audioUsageInfo['max_file_bytes'] ?? \App\Services\SongAudioService::MAX_FILE_BYTES)
                                : \App\Services\SongAudioService::getMaxFileBytes(
                                    !empty($activeChurchId) ? (int) $activeChurchId : null,
                                    empty($activeChurchId) ? (\App\Core\Auth::personalOwnerId() ?? 0) : null
                                );
                            ?>
                            <div class="form-text small d-flex flex-wrap justify-content-between gap-2">
                                <span>
                                    Formatos livianos: MP3, M4A, OGG, WAV o WEBM · Máx. <?= htmlspecialchars(\App\Services\SongAudioService::formatBytes($formAudioMaxBytes), ENT_QUOTES, 'UTF-8') ?> por canción.
                                    <?= $existingAudioUrl !== '' ? 'Subir uno nuevo reemplaza el actual.' : '' ?>
                                </span>
                                <?php if ($audioUsageInfo !== null): ?>
                                    <span class="text-muted">
                                        Cuota: <strong><?= htmlspecialchars(\App\Services\SongAudioService::formatBytes((int) $audioUsageInfo['bytes']), ENT_QUOTES, 'UTF-8') ?></strong> / <?= htmlspecialchars(\App\Services\SongAudioService::formatBytes((int) $audioUsageInfo['max_bytes']), ENT_QUOTES, 'UTF-8') ?>
                                        (<?= (int) $audioUsageInfo['files'] ?> / <?= (int) $audioUsageInfo['max_files'] ?> audios)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="border-top pt-3 mt-3">
                        <div class="small fw-semibold text-body-secondary mb-2">
                            <i class="bi bi-shield-check me-1 text-primary"></i>Derechos de autor y licencia
                        </div>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="hm-permission-box" for="dominio_publico">
                                    <div class="d-flex align-items-center justify-content-between gap-3 w-100">
                                        <span class="small fw-medium d-flex align-items-center gap-1">
                                            <i class="bi bi-globe2 text-success"></i>
                                            <span>Dominio público</span>
                                            <i class="bi bi-info-circle text-muted" role="button" tabindex="0"
                                               data-bs-toggle="tooltip" data-bs-placement="top"
                                               data-bs-title="Actívalo solo si la letra es de dominio público (himnos tradicionales sin derechos vigentes). Permite copiar la canción entre iglesias distintas y muestra «Dominio público» en el proyector."
                                               aria-label="Información sobre Dominio público"
                                               onclick="event.preventDefault();"></i>
                                        </span>
                                        <span class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="dominio_publico" name="dominio_publico" value="1"
                                                   <?= ($isEdit && (int) ($song['dominio_publico'] ?? 0) === 1) ? 'checked' : '' ?>>
                                        </span>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-5" id="copyrightFieldWrap">
                                <label for="copyright" class="form-label small fw-semibold mb-1">Copyright / Editorial</label>
                                <input type="text"
                                       class="form-control form-control-sm"
                                       id="copyright"
                                       name="copyright"
                                       maxlength="255"
                                       placeholder="Ej: © 2018 Good Music Co."
                                       value="<?= htmlspecialchars((string) ($song['copyright'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-3" id="ccliSongFieldWrap">
                                <label for="ccli_cancion" class="form-label small fw-semibold mb-1">N.º CCLI canción</label>
                                <input type="text"
                                       class="form-control form-control-sm font-monospace"
                                       id="ccli_cancion"
                                       name="ccli_cancion"
                                       maxlength="32"
                                       placeholder="Ej: 7019822"
                                       value="<?= htmlspecialchars((string) ($song['ccli_cancion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    </div>

                    <?php if ($canToggleVisible): ?>
                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <label class="hm-permission-box" for="visible">
                                    <div class="d-flex align-items-center justify-content-between gap-3 w-100">
                                        <span class="small fw-medium d-flex align-items-center gap-1">
                                            <span>Visible para todos</span>
                                            <i class="bi bi-info-circle text-muted" role="button" tabindex="0"
                                               data-bs-toggle="tooltip" data-bs-placement="top"
                                               data-bs-title="Si está desactivado, solo el creador y el Administrador podrán ver esta canción en los listados y buscadores (sí contará en estadísticas)."
                                               aria-label="Si está desactivado, solo el creador y el Administrador podrán ver esta canción en los listados y buscadores (sí contará en estadísticas)."
                                               onclick="event.preventDefault();"></i>
                                        </span>
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="visible" name="visible"
                                                   <?= (!$isEdit || (int) ($song['visible'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        </span>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="hm-permission-box" for="editable">
                                    <div class="d-flex align-items-center justify-content-between gap-3 w-100">
                                        <span class="small fw-medium d-flex align-items-center gap-1">
                                            <span>Permitir edición a Editores</span>
                                            <i class="bi bi-info-circle text-muted" role="button" tabindex="0"
                                               data-bs-toggle="tooltip" data-bs-placement="top"
                                               data-bs-title="Si está desactivado, solo los Administradores y el creador podrán editar esta canción."
                                               aria-label="Si está desactivado, solo los Administradores y el creador podrán editar esta canción."
                                               onclick="event.preventDefault();"></i>
                                        </span>
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="editable" name="editable"
                                                   <?= (!$isEdit || (int) ($song['editable'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        </span>
                                    </div>
                                </label>
                            </div>
                            <div class="col-md-4">
                                <label class="hm-permission-box" for="eliminable">
                                    <div class="d-flex align-items-center justify-content-between gap-3 w-100">
                                        <span class="small fw-medium d-flex align-items-center gap-1">
                                            <span>Permitir eliminación a Editores</span>
                                            <i class="bi bi-info-circle text-muted" role="button" tabindex="0"
                                               data-bs-toggle="tooltip" data-bs-placement="top"
                                               data-bs-title="Si está desactivado, solo los Administradores y el creador podrán eliminar esta canción."
                                               aria-label="Si está desactivado, solo los Administradores y el creador podrán eliminar esta canción."
                                               onclick="event.preventDefault();"></i>
                                        </span>
                                        <span class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="eliminable" name="eliminable"
                                                   <?= ($isEdit && (int) ($song['eliminable'] ?? 0) === 1) ? 'checked' : '' ?>>
                                        </span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Contenedor propio: Autor(es) / Intérprete(s) (mitad en pantalla grande) -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold d-flex justify-content-between align-items-center gap-2">
                    <span class="text-truncate"><i class="bi bi-mic me-2 text-primary"></i>Autor(es) / Intérprete(s)</span>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span id="authorCountLabel" class="small fw-normal text-muted">0 seleccionados</span>
                        <button type="button" class="hm-mini-round" style="margin: -3px 0;"
                                data-bs-toggle="modal" data-bs-target="#quickAuthorModal"
                                title="Agregar un autor o intérprete nuevo sin salir de esta pantalla"
                                aria-label="Nuevo autor o intérprete">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body d-flex flex-column">
                    <div id="selectedAuthorChips" class="hm-author-chips mb-2"></div>

                    <div class="input-group input-group-sm mb-3">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="authorSearch" class="form-control" placeholder="Buscar autor o intérprete...">
                    </div>

                    <div id="authorChecklist" class="hm-author-list flex-grow-1" role="group" aria-label="Lista de autores e intérpretes">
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
                </div>
            </div>
        </div>

        <!-- Contenedor propio: Tags / Tópicos (mitad en pantalla grande) -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold d-flex justify-content-between align-items-center gap-2">
                    <span class="text-truncate"><i class="bi bi-tags me-2 text-primary"></i>Tags / Tópicos</span>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <span id="tagCountLabel" class="small fw-normal text-muted">0 seleccionados</span>
                        <button type="button" class="hm-mini-round" style="margin: -3px 0;"
                                data-bs-toggle="modal" data-bs-target="#quickTagModal"
                                title="Agregar un tag o tópico nuevo sin salir de esta pantalla"
                                aria-label="Nuevo tag o tópico">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body d-flex flex-column">
                    <div id="selectedTagChips" class="hm-author-chips mb-2"></div>

                    <div class="input-group input-group-sm mb-3">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" id="tagSearch" class="form-control" placeholder="Buscar tópico (ej: infantil, piedad)...">
                    </div>

                    <div id="tagChecklist" class="hm-author-list flex-grow-1" role="group" aria-label="Lista de tags y tópicos">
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
                </div>
            </div>
        </div>

        <!-- Acciones finales fuera de contenedores -->
        <div class="col-12 d-flex flex-wrap justify-content-end align-items-center gap-2 pt-1">
            <?php if ($canDelete): ?>
                <button type="submit" form="deleteSongForm" class="hm-ghost-action-btn"
                        data-confirm="¿Seguro que deseas eliminar esta canción?"
                        data-confirm-title="Eliminar canción"
                        data-confirm-ok="Eliminar"
                        data-confirm-variant="danger">
                    <i class="bi bi-trash me-1"></i>Eliminar Canción
                </button>
            <?php endif; ?>
            <?php if (!$isEdit || $isDraft): ?>
                <button type="submit" name="save_mode" value="draft" class="btn btn-outline-secondary px-3"
                        data-confirm="¿Guardar esta canción como borrador? No aparecerá en buscadores ni en estadísticas hasta que la publiques."
                        data-confirm-title="Guardar borrador"
                        data-confirm-ok="Guardar borrador"
                        data-confirm-variant="warning">
                    <i class="bi bi-file-earmark-text me-1"></i><?= $isDraft ? 'Guardar Borrador' : 'Guardar como Borrador' ?>
                </button>
            <?php endif; ?>
            <?php if ($isDraft): ?>
                <button type="submit" name="save_mode" value="publish" class="btn btn-success px-4"
                        data-confirm="¿Publicar este borrador en el himnario?"
                        data-confirm-title="Publicar canción"
                        data-confirm-ok="Publicar"
                        data-confirm-variant="success">
                    <i class="bi bi-send-check me-1"></i>Publicar Canción
                </button>
            <?php else: ?>
                <button type="submit" name="save_mode" value="publish" class="btn btn-primary px-4"
                        data-confirm="<?= $isEdit ? '¿Guardar los cambios realizados en esta canción?' : '¿Registrar esta nueva canción en el himnario?' ?>"
                        data-confirm-title="<?= $isEdit ? 'Guardar cambios' : 'Registrar canción' ?>"
                        data-confirm-ok="<?= $isEdit ? 'Guardar' : 'Registrar' ?>"
                        data-confirm-variant="primary">
                    <i class="bi bi-save me-1"></i><?= $isEdit ? 'Guardar Cambios' : 'Registrar Canción' ?>
                </button>
            <?php endif; ?>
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

<!-- Modal de instrucciones de formato según el tipo de canción seleccionado -->
<div class="modal fade" id="songFormatGuideModal" tabindex="-1" aria-labelledby="songFormatGuideModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title h6 fw-bold" id="songFormatGuideModalLabel">
                    <i class="bi bi-lightbulb-fill me-2 text-primary"></i>Cómo escribir correctamente las diapositivas
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <!-- Guía para Canción -->
                <div id="modalLyricsGuide">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            <ol class="hm-format-guide-list">
                                <li><strong>No pegues toda la canción junta:</strong> deja <strong>una línea vacía</strong> (presiona <kbd>Enter</kbd> dos veces) para crear una nueva diapositiva. Usa idealmente <strong>2 a 6 líneas</strong> por diapositiva.</li>
                                <li><strong>Títulos siempre entre corchetes:</strong> escribe <code>[VERSO 1]</code>, <code>[CORO]</code>, <code>[PUENTE]</code> o <code>[PRE-CORO]</code> en la primera línea de la diapositiva, o selecciona el texto y usa el botón <strong>Título</strong>.</li>
                                <li><strong>Repeticiones y formato rápido:</strong> rodea frases repetidas con <code>/ /</code> usando <strong>Repetir</strong>, quita barras con <strong>Quitar repetición</strong> o pasa texto a minúsculas con <strong>Transformar a minúscula</strong><span class="d-none d-lg-inline"> (también disponibles con clic derecho)</span>.</li>
                                <li class="d-none d-lg-list-item"><strong>Vista Previa interactiva:</strong> a la derecha puedes escribir directamente en cada diapositiva, agregar nuevas con <strong>+</strong>, eliminarlas o arrastrarlas para cambiar su orden.</li>
                                <li><strong>Tiempo automático (opcional):</strong> indica los segundos por diapositiva en el cuadro de cada tarjeta de Vista Previa o en la etiqueta, por ejemplo <code>[CORO | 12s]</code> o <code>[12s]</code>.</li>
                                <li><strong>Acordes opcionales (ChordPro):</strong> escribe acordes entre corchetes dentro de la línea, por ejemplo <code>[G]Sublime [C]gracia</code> o <code>[Sol]Sublime [Do]gracia</code>. Nunca aparecen en el proyector; solo se muestran en Vista Simple, Pantalla de Retorno, Impresión y Lista compartida (con transposición).</li>
                                <?php if ($maxChars > 0): ?>
                                    <li><strong>Límite por línea:</strong> procura no superar los <strong><?= $maxChars ?> caracteres por línea</strong> para que el texto se lea nítido en el proyector (los acordes no cuentan para el límite).</li>
                                <?php endif; ?>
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

                <!-- Guía para Nota -->
                <div id="modalNoteGuide" class="d-none">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            <ol class="hm-format-guide-list">
                                <li><strong>Solo muestra su contenido:</strong> al proyectar una Nota <strong>no se agrega portada inicial ni diapositiva de FIN</strong>; se proyecta directamente el texto que escribas.</li>
                                <li><strong>Divide mensajes largos:</strong> deja <strong>una línea vacía</strong> (presiona <kbd>Enter</kbd> dos veces) para crear otra diapositiva. Usa idealmente <strong>2 a 6 líneas</strong> por pantalla para que se lea claro.</li>
                                <li><strong>Encabezado opcional:</strong> puedes destacar un título arriba entre corchetes (ej. <code>[AVISO]</code>, <code>[RECORDATORIO]</code>) con el botón <strong>Título</strong><span class="d-none d-lg-inline"> y revisarlo en la <strong>Vista Previa</strong> a la derecha antes de guardar</span>.</li>
                                <li><strong>Tiempo automático (opcional):</strong> puedes asignar segundos por pantalla (ej. <code>[AVISO | 10s]</code> o <code>[10s]</code>) para proyectar avisos en ciclo automático.</li>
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

                <!-- Guía para Mix -->
                <div id="modalMixGuide" class="d-none">
                    <ol class="hm-format-guide-list">
                        <li><strong>Alabanzas existentes:</strong> busca por título, código o letra y presiona <strong>Agregar</strong>. Puedes adaptar o acortar su letra dentro del Mix <strong>sin modificar la canción original</strong> del himnario.</li>
                        <li><strong>Alabanza nueva:</strong> presiona <strong>Alabanza nueva</strong> para incluir una canción que solo vivirá dentro de este Mix.</li>
                        <li><strong>Formato rápido:</strong> deja <strong>una línea vacía</strong> (<kbd>Enter</kbd> dos veces) para separar diapositivas y usa los botones superiores de <strong>Título</strong>, <strong>Repetir</strong>, <strong>Quitar repetición</strong> o <strong>Transformar a minúscula</strong><span class="d-none d-lg-inline"> (también disponibles con clic derecho)</span>.</li>
                        <li class="d-none d-lg-list-item"><strong>Vista Previa interactiva:</strong> a la derecha puedes escribir directamente en cualquier diapositiva del Mix, agregar nuevas con <strong>+</strong>, eliminarlas o arrastrarlas para reordenarlas.</li>
                        <li><strong>Tiempo automático (opcional):</strong> asigna segundos a cada diapositiva desde el cuadro de la Vista Previa o con etiquetas como <code>[CORO | 12s]</code> o <code>[12s]</code>.</li>
                    </ol>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Importador rápido de letras (.txt o texto pegado) -->
<div class="modal fade" id="lyricsImporterModal" tabindex="-1" aria-labelledby="lyricsImporterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title h6 fw-bold" id="lyricsImporterModalLabel">
                    <i class="bi bi-file-earmark-arrow-up me-2 text-primary"></i>Importar y formatear letra rápido
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <label for="importerFileInput" class="btn btn-outline-secondary btn-sm mb-0">
                        <i class="bi bi-folder2-open me-1"></i>Cargar archivo .txt
                    </label>
                    <input type="file" id="importerFileInput" accept=".txt,text/plain" class="d-none">
                    <span id="importerPreviewCount" class="badge rounded-pill text-bg-light border text-secondary">0 diapositivas estimadas</span>
                </div>
                <textarea id="importerRawText" class="form-control font-monospace mb-3" rows="8" placeholder="Pega aquí la letra desde internet, WhatsApp o un bloc de notas...&#10;&#10;Ejemplo:&#10;Estrofa 1:&#10;Sublime gracia del Señor...&#10;&#10;Coro:&#10;Mi corazón entona la canción..."></textarea>
                <div class="row g-2 align-items-center small">
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="importerDetectTitles" checked>
                            <label class="form-check-label" for="importerDetectTitles">Detectar secciones (Coro, Estrofa...)</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="importerWrapLines" checked>
                            <label class="form-check-label" for="importerWrapLines">Ajustar líneas largas (máx. <?= $maxChars > 0 ? $maxChars : 45 ?> car.)</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="importerLinesPerSlide" class="form-label mb-1 fw-semibold">División en diapositivas</label>
                        <select id="importerLinesPerSlide" class="form-select form-select-sm">
                            <option value="0">Mantener párrafos originales</option>
                            <option value="2">Dividir cada 2 líneas</option>
                            <option value="4" selected>Dividir cada 4 líneas</option>
                            <option value="6">Dividir cada 6 líneas</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3 mt-3 pt-2 border-top small">
                    <span class="fw-semibold text-muted">Al aplicar:</span>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="importerMode" id="importerModeReplace" value="replace" checked>
                        <label class="form-check-label" for="importerModeReplace">Reemplazar contenido actual</label>
                    </div>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="importerMode" id="importerModeAppend" value="append">
                        <label class="form-check-label" for="importerModeAppend">Agregar al final</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnApplyLyricsImport" class="btn btn-primary btn-sm">
                    <i class="bi bi-magic me-1"></i>Formatear e insertar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Menú contextual de formato y edición (solo escritorio >= 992px) -->
<div id="editorContextMenu" class="hm-context-menu d-none" role="menu" aria-label="Menú de edición y formato">
    <button type="button" class="dropdown-item" role="menuitem" data-format-action="title">
        <i class="bi bi-type-h2 text-primary"></i><span>Título</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-format-action="repeat">
        <i class="bi bi-slash-lg text-secondary"></i><span>Repetir</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-format-action="unrepeat">
        <i class="bi bi-dash-circle text-secondary"></i><span>Quitar repetición</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-format-action="lowercase">
        <i class="bi bi-type text-secondary"></i><span>Transformar a minúscula</span>
    </button>
    <hr class="dropdown-divider my-1">
    <button type="button" class="dropdown-item" role="menuitem" data-slide-action="move-up">
        <i class="bi bi-arrow-up text-secondary"></i><span>Mover diapositiva arriba</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-slide-action="move-down">
        <i class="bi bi-arrow-down text-secondary"></i><span>Mover diapositiva abajo</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-slide-action="duplicate">
        <i class="bi bi-files text-secondary"></i><span>Duplicar diapositiva</span>
    </button>
    <button type="button" class="dropdown-item text-danger" role="menuitem" data-slide-action="delete">
        <i class="bi bi-trash"></i><span>Eliminar diapositiva</span>
    </button>
    <hr class="dropdown-divider my-1">
    <button type="button" class="dropdown-item" role="menuitem" data-history-action="undo">
        <i class="bi bi-arrow-counterclockwise text-secondary"></i><span>Deshacer</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-history-action="redo">
        <i class="bi bi-arrow-clockwise text-secondary"></i><span>Rehacer</span>
    </button>
    <hr class="dropdown-divider my-1">
    <button type="button" class="dropdown-item" role="menuitem" data-clipboard-action="cut">
        <i class="bi bi-scissors text-secondary"></i><span>Cortar</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-clipboard-action="copy">
        <i class="bi bi-clipboard text-secondary"></i><span>Copiar</span>
    </button>
    <button type="button" class="dropdown-item" role="menuitem" data-clipboard-action="paste">
        <i class="bi bi-clipboard-check text-secondary"></i><span>Pegar</span>
    </button>
</div>

<!-- Menú selector de alabanza destino al agregar diapositiva en modo Mix -->
<div id="mixAddSlideMenu" class="hm-context-menu d-none" role="menu" aria-label="Elegir alabanza para agregar diapositiva"></div>

<script src="<?= htmlspecialchars($baseUrl . '/assets/js/chords.js', ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(() => {
    const maxCharsPerLine = <?= $maxChars ?>;
    const stripChordsForLen = (s) => (window.HMChords ? window.HMChords.stripChords(s) : String(s || ''));
    const projectorConfig = <?= json_encode($projectorConfig, $jsonFlags) ?>;
    let mixItems          = <?= json_encode($initialMix, $jsonFlags) ?>;

    const typeSelect           = document.getElementById('id_tipo_cancion');
    const formatToolbarCol     = document.getElementById('formatToolbarCol');
    const editorContextMenu    = document.getElementById('editorContextMenu');
    const mixAddSlideMenu      = document.getElementById('mixAddSlideMenu');
    const editorMainCol        = document.getElementById('editorMainCol');
    const liveSlidesCol        = document.getElementById('liveSlidesCol');
    const lyricsCard           = document.getElementById('lyricsCard');
    const liveSlidesCard       = document.getElementById('liveSlidesPreviewCard');
    const liveSlidesGrid       = document.getElementById('liveSlidesGrid');
    const previewSlidesCount   = document.getElementById('previewSlidesCount');
    const btnAddPreviewSlide   = document.getElementById('btnAddPreviewSlide');
    const lyricsTextarea       = document.getElementById('contenido');
    const currentLineCounter   = document.getElementById('currentLineCounter');
    const lineLimitWarning     = document.getElementById('lineLimitWarning');
    const lineLimitStatus      = document.getElementById('lineLimitStatus');
    const structureWarning     = document.getElementById('structureWarning');
    const SONG_CONTENT_URL_BASE = <?= json_encode($baseUrl . '/songs/content/', $jsonFlags) ?>;
    const mixBuilderCard           = document.getElementById('mixBuilderCard');
    const mixSongSearch            = document.getElementById('mixSongSearch');
    const mixSongSearchField       = document.getElementById('mixSongSearchField');
    const mixSongSearchValueSelect = document.getElementById('mixSongSearchValueSelect');
    const mixSearchContentStatus   = document.getElementById('mixSearchContentStatus');
    const mixSelector              = document.getElementById('mixSongSelector');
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
        const currentLen       = Array.from(stripChordsForLen(currentLineText)).length;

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
            const len = Array.from(stripChordsForLen(trimmed)).length;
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
        flushTypingHistorySnapshot();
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
        pushLyricsHistory();
    }

    // 3. Historial de Deshacer/Rehacer + Portapapeles confiable en Mac + Formato compartido (Canción y Mix)
    const MAX_HISTORY_ENTRIES = 120;
    let lyricsHistory         = [];
    let lyricsHistoryIndex    = -1;
    let isRestoringHistory    = false;
    let typingHistoryTimer    = null;
    let internalClipboardText = '';
    let savedContextTarget    = null;

    let activeSlideEditor = null;
    let activeMixEditor   = null;
    let lastFormatSource  = 'textarea';

    function getActiveTextareaTarget() {
        if (isMixSelected()) {
            if (activeMixEditor && document.contains(activeMixEditor.el)) {
                return { ...activeMixEditor, isMix: true };
            }
            const firstCard = mixList?.querySelector('.hm-mix-card');
            const firstTa   = firstCard?.querySelector('.mix-item-content-input');
            const firstInfo = firstCard?.querySelector('.mix-item-limit-info');
            if (firstTa) {
                return { el: firstTa, mixIndex: Number(firstCard.dataset.index || 0), limitInfoEl: firstInfo, isMix: true };
            }
            return null;
        }
        if (lyricsTextarea) {
            return { el: lyricsTextarea, mixIndex: -1, limitInfoEl: null, isMix: false };
        }
        return null;
    }

    function syncActiveTextareaAfterEdit(taTarget, enforceLimit = false) {
        if (!taTarget || !taTarget.el) return;
        if (taTarget.isMix && taTarget.mixIndex >= 0 && taTarget.mixIndex < mixItems.length) {
            mixItems[taTarget.mixIndex].contenido = taTarget.el.value;
            if (taTarget.limitInfoEl) {
                updateMixTextareaLimitInfo(taTarget.el, taTarget.limitInfoEl);
            }
            renderLiveSlidesPreview(false);
        } else {
            handleLyricsUpdate(enforceLimit);
        }
    }

    function captureLyricsSnapshot() {
        const inPreview = isUsingPreviewEditor();
        let slideIndex = -1;
        let slideCaret = 0;
        if (inPreview && activeSlideEditor && document.contains(activeSlideEditor.el)) {
            slideIndex = typeof activeSlideEditor.index === 'number' ? activeSlideEditor.index : -1;
            slideCaret = getCaretOffset(activeSlideEditor.el);
        }

        if (isMixSelected()) {
            const itemsCopy = mixItems.map(i => ({
                id: Number(i.id || 0),
                codigo: String(i.codigo || ''),
                titulo: String(i.titulo || ''),
                tono: String(i.tono || ''),
                contenido: String(i.contenido || ''),
            }));
            const taTarget = getActiveTextareaTarget();
            return {
                mode: 'mix',
                signature: JSON.stringify(itemsCopy),
                items: itemsCopy,
                activeMixIndex: taTarget ? taTarget.mixIndex : -1,
                selStart: taTarget?.el ? (taTarget.el.selectionStart || 0) : 0,
                selEnd: taTarget?.el ? (taTarget.el.selectionEnd || 0) : 0,
                source: inPreview ? 'preview' : 'mix-textarea',
                slideIndex,
                slideCaret,
            };
        }

        return {
            mode: 'song',
            signature: lyricsTextarea ? lyricsTextarea.value : '',
            value: lyricsTextarea ? lyricsTextarea.value : '',
            selStart: lyricsTextarea ? (lyricsTextarea.selectionStart || 0) : 0,
            selEnd: lyricsTextarea ? (lyricsTextarea.selectionEnd || 0) : 0,
            source: inPreview ? 'preview' : 'textarea',
            slideIndex,
            slideCaret,
        };
    }

    function updateHistoryButtonsState() {
        const canUndo = lyricsHistoryIndex > 0;
        const canRedo = lyricsHistoryIndex >= 0 && lyricsHistoryIndex < lyricsHistory.length - 1;
        editorContextMenu?.querySelectorAll('[data-history-action="undo"]').forEach(btn => {
            btn.disabled = !canUndo;
        });
        editorContextMenu?.querySelectorAll('[data-history-action="redo"]').forEach(btn => {
            btn.disabled = !canRedo;
        });
    }

    function initLyricsHistory() {
        lyricsHistory = [captureLyricsSnapshot()];
        lyricsHistoryIndex = 0;
        updateHistoryButtonsState();
    }

    function pushLyricsHistory(force = false) {
        if (isRestoringHistory) return;
        const snap = captureLyricsSnapshot();
        const current = lyricsHistory[lyricsHistoryIndex];
        if (!force && current && current.mode === snap.mode && current.signature === snap.signature) {
            current.selStart   = snap.selStart;
            current.selEnd     = snap.selEnd;
            current.source     = snap.source;
            current.slideIndex = snap.slideIndex;
            current.slideCaret = snap.slideCaret;
            if (snap.mode === 'mix') {
                current.activeMixIndex = snap.activeMixIndex;
            }
            return;
        }
        lyricsHistory = lyricsHistory.slice(0, lyricsHistoryIndex + 1);
        lyricsHistory.push(snap);
        if (lyricsHistory.length > MAX_HISTORY_ENTRIES) {
            lyricsHistory.shift();
        }
        lyricsHistoryIndex = lyricsHistory.length - 1;
        updateHistoryButtonsState();
    }

    function scheduleTypingHistorySnapshot() {
        if (isRestoringHistory) return;
        clearTimeout(typingHistoryTimer);
        typingHistoryTimer = setTimeout(() => {
            typingHistoryTimer = null;
            pushLyricsHistory();
        }, 350);
    }

    function flushTypingHistorySnapshot() {
        if (typingHistoryTimer) {
            clearTimeout(typingHistoryTimer);
            typingHistoryTimer = null;
            pushLyricsHistory();
        }
    }

    function restoreHistoryAt(targetIndex) {
        if (targetIndex < 0 || targetIndex >= lyricsHistory.length) return;
        const snap = lyricsHistory[targetIndex];
        const expectedMode = isMixSelected() ? 'mix' : 'song';
        if (!snap || snap.mode !== expectedMode) return;

        isRestoringHistory = true;
        clearTimeout(typingHistoryTimer);
        typingHistoryTimer = null;

        const wasInPreview = isUsingPreviewEditor()
            || Boolean(liveSlidesGrid && liveSlidesGrid.contains(document.activeElement));
        const prevPreviewScrollTop = liveSlidesGrid ? liveSlidesGrid.scrollTop : 0;
        const prevWindowScrollX    = window.scrollX;
        const prevWindowScrollY    = window.scrollY;
        const prevActiveTa         = getActiveTextareaTarget()?.el || null;
        const prevTaScrollTop      = prevActiveTa ? prevActiveTa.scrollTop : 0;

        lyricsHistoryIndex = targetIndex;

        if (snap.mode === 'mix') {
            mixItems = snap.items.map(i => ({ ...i }));
            renderMixList(null, { skipPreviewRender: true });
            renderLiveSlidesPreview(true, { skipAutoScroll: true });

            const restoreInPreview = (wasInPreview || snap.source === 'preview')
                && isDesktopPreviewLayout()
                && liveSlidesGrid;

            if (restoreInPreview) {
                const cards = liveSlidesGrid.querySelectorAll('.hm-preview-slide-card');
                const targetIdx = snap.slideIndex >= 0
                    ? Math.min(snap.slideIndex, cards.length - 1)
                    : Math.min(Math.max(0, lastActivePreviewIdx), cards.length - 1);
                liveSlidesGrid.scrollTop = prevPreviewScrollTop;
                if (targetIdx >= 0 && cards[targetIdx]) {
                    const editableEl = cards[targetIdx].querySelector('.hm-preview-lyrics[contenteditable="true"]');
                    if (editableEl) {
                        editableEl.focus({ preventScroll: true });
                        const rawLen = getEditableRawText(editableEl).length;
                        setCaretOffset(editableEl, Math.min(snap.slideCaret || 0, rawLen));
                    }
                    cards.forEach((c, i) => c.classList.toggle('is-active', i === targetIdx));
                    lastActivePreviewIdx = targetIdx;
                }
            } else if (snap.activeMixIndex >= 0) {
                const mixCard = mixList?.querySelector(`.hm-mix-card[data-index="${snap.activeMixIndex}"]`);
                const mixTa   = mixCard?.querySelector('.mix-item-content-input');
                const infoEl  = mixCard?.querySelector('.mix-item-limit-info');
                if (mixTa) {
                    activeSlideEditor = null;
                    activeMixEditor   = { el: mixTa, mixIndex: snap.activeMixIndex, limitInfoEl: infoEl };
                    lastFormatSource  = 'mix-textarea';
                    const safeStart = Math.max(0, Math.min(mixTa.value.length, snap.selStart));
                    const safeEnd   = Math.max(0, Math.min(mixTa.value.length, snap.selEnd));
                    mixTa.focus({ preventScroll: true });
                    mixTa.setSelectionRange(safeStart, safeEnd);
                    mixTa.scrollTop = prevTaScrollTop;
                }
                if (liveSlidesGrid) liveSlidesGrid.scrollTop = prevPreviewScrollTop;
            }

            requestAnimationFrame(() => {
                if (liveSlidesGrid) liveSlidesGrid.scrollTop = prevPreviewScrollTop;
                window.scrollTo(prevWindowScrollX, prevWindowScrollY);
            });

            isRestoringHistory = false;
            updateHistoryButtonsState();
            return;
        }

        if (!lyricsTextarea) {
            isRestoringHistory = false;
            return;
        }

        const prevTextareaScrollTop = lyricsTextarea.scrollTop;
        lyricsTextarea.value = snap.value;
        const safeStart = Math.max(0, Math.min(snap.value.length, snap.selStart));
        const safeEnd   = Math.max(0, Math.min(snap.value.length, snap.selEnd));

        updateLineLimitFeedback(false);
        updateStructureFeedback();
        renderLiveSlidesPreview(true, { skipAutoScroll: true });

        const restoreInPreview = (wasInPreview || snap.source === 'preview')
            && isDesktopPreviewLayout()
            && liveSlidesGrid;

        if (restoreInPreview) {
            const cards = liveSlidesGrid.querySelectorAll('.hm-preview-slide-card');
            const targetIdx = snap.slideIndex >= 0
                ? Math.min(snap.slideIndex, cards.length - 1)
                : Math.min(Math.max(0, lastActivePreviewIdx), cards.length - 1);
            liveSlidesGrid.scrollTop = prevPreviewScrollTop;
            if (targetIdx >= 0 && cards[targetIdx]) {
                const editableEl = cards[targetIdx].querySelector('.hm-preview-lyrics[contenteditable="true"]');
                if (editableEl) {
                    editableEl.focus({ preventScroll: true });
                    const rawLen = getEditableRawText(editableEl).length;
                    setCaretOffset(editableEl, Math.min(snap.slideCaret || 0, rawLen));
                }
                cards.forEach((c, i) => c.classList.toggle('is-active', i === targetIdx));
                lastActivePreviewIdx = targetIdx;
            }
            lyricsTextarea.scrollTop = prevTextareaScrollTop;
        } else {
            activeSlideEditor = null;
            lastFormatSource  = 'textarea';
            lyricsTextarea.focus({ preventScroll: true });
            lyricsTextarea.setSelectionRange(safeStart, safeEnd);
            lyricsTextarea.scrollTop = prevTextareaScrollTop;
            if (liveSlidesGrid) liveSlidesGrid.scrollTop = prevPreviewScrollTop;
        }

        requestAnimationFrame(() => {
            if (liveSlidesGrid) liveSlidesGrid.scrollTop = prevPreviewScrollTop;
            lyricsTextarea.scrollTop = prevTextareaScrollTop;
            window.scrollTo(prevWindowScrollX, prevWindowScrollY);
        });

        isRestoringHistory = false;
        updateHistoryButtonsState();
    }

    function undoLyricsChange() {
        flushTypingHistorySnapshot();
        if (lyricsHistoryIndex > 0) {
            restoreHistoryAt(lyricsHistoryIndex - 1);
        }
    }

    function redoLyricsChange() {
        if (lyricsHistoryIndex < lyricsHistory.length - 1) {
            restoreHistoryAt(lyricsHistoryIndex + 1);
        }
    }

    function copyTextToClipboard(text) {
        const value = String(text ?? '');
        if (!value) return false;
        internalClipboardText = value;

        let copiedSync = false;
        const prevActive = document.activeElement;
        const prevWindowScrollX = window.scrollX;
        const prevWindowScrollY = window.scrollY;
        const activeTa = getActiveTextareaTarget()?.el || null;
        const prevTextareaScroll = activeTa ? activeTa.scrollTop : 0;

        try {
            const helper = document.createElement('textarea');
            helper.value = value;
            helper.setAttribute('readonly', '');
            helper.style.position = 'fixed';
            helper.style.top = '-9999px';
            helper.style.left = '-9999px';
            helper.style.opacity = '0';
            helper.style.pointerEvents = 'none';
            document.body.appendChild(helper);
            helper.focus({ preventScroll: true });
            helper.select();
            helper.setSelectionRange(0, value.length);
            copiedSync = document.execCommand('copy');
            document.body.removeChild(helper);
        } catch {
            copiedSync = false;
        } finally {
            if (prevActive && typeof prevActive.focus === 'function' && document.contains(prevActive)) {
                prevActive.focus({ preventScroll: true });
            }
            if (activeTa) {
                activeTa.scrollTop = prevTextareaScroll;
            }
            window.scrollTo(prevWindowScrollX, prevWindowScrollY);
        }

        if (window.isSecureContext && navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(value).catch(() => {});
        }
        return copiedSync;
    }

    function findSlideIndexAtTextareaOffset(pos, mixIndex = -1) {
        if (!Array.isArray(currentPreviewBlocks) || currentPreviewBlocks.length === 0) return -1;
        for (let i = 0; i < currentPreviewBlocks.length; i++) {
            const b = currentPreviewBlocks[i];
            if (mixIndex >= 0 && Number(b.mixItemIndex) !== mixIndex) continue;
            if (pos >= b.start && pos <= b.end) return i;
        }
        let nearest = -1;
        let minDist = Infinity;
        currentPreviewBlocks.forEach((b, i) => {
            if (mixIndex >= 0 && Number(b.mixItemIndex) !== mixIndex) return;
            const dist = pos < b.start ? (b.start - pos) : (pos - b.end);
            if (dist < minDist) {
                minDist = dist;
                nearest = i;
            }
        });
        return nearest;
    }

    function captureEditorContextTarget() {
        if (isUsingPreviewEditor()) {
            const el = activeSlideEditor.el;
            const raw = getEditableRawText(el);
            const { start, end } = getSelectionOffsets(el);
            return {
                source: 'preview',
                slideEditor: activeSlideEditor,
                slideIndex: typeof activeSlideEditor.index === 'number' ? activeSlideEditor.index : -1,
                start,
                end,
                text: raw.slice(start, end),
            };
        }
        const taTarget = getActiveTextareaTarget();
        if (taTarget && taTarget.el) {
            const start = taTarget.el.selectionStart || 0;
            const end   = taTarget.el.selectionEnd || 0;
            return {
                source: taTarget.isMix ? 'mix-textarea' : 'textarea',
                textareaTarget: taTarget,
                slideIndex: findSlideIndexAtTextareaOffset(start, taTarget.isMix ? taTarget.mixIndex : -1),
                start,
                end,
                text: taTarget.el.value.slice(start, end),
            };
        }
        return null;
    }

    function computeFormattedSelection(selected, action) {
        const leadingSpaces  = selected.match(/^\s*/)?.[0] ?? '';
        const trailingSpaces = selected.match(/\s*$/)?.[0] ?? '';
        const core           = selected.trim();

        if (action === 'title') {
            if (core === '') {
                const replacement = '[CORO]';
                return { changed: true, replacement, innerStartOffset: 1, innerEndOffset: 5 };
            }
            if (core.startsWith('[') && core.endsWith(']') && core.length > 2) {
                const unwrapped = core.slice(1, -1);
                return {
                    changed: true,
                    replacement: leadingSpaces + unwrapped + trailingSpaces,
                    innerStartOffset: leadingSpaces.length,
                    innerEndOffset: leadingSpaces.length + unwrapped.length,
                };
            }
            const formatted = `[${core.toUpperCase()}]`;
            return {
                changed: true,
                replacement: leadingSpaces + formatted + trailingSpaces,
                innerStartOffset: leadingSpaces.length,
                innerEndOffset: leadingSpaces.length + formatted.length,
            };
        }

        if (action === 'repeat') {
            if (core === '') {
                const replacement = '/texto repetido/';
                return { changed: true, replacement, innerStartOffset: 1, innerEndOffset: replacement.length - 1 };
            }
            const formatted = `/${core}/`;
            return {
                changed: true,
                replacement: leadingSpaces + formatted + trailingSpaces,
                innerStartOffset: leadingSpaces.length,
                innerEndOffset: leadingSpaces.length + formatted.length,
            };
        }

        if (action === 'unrepeat') {
            if (core.startsWith('/') && core.endsWith('/') && core.length >= 2) {
                const unwrapped = core.slice(1, -1);
                return {
                    changed: true,
                    replacement: leadingSpaces + unwrapped + trailingSpaces,
                    innerStartOffset: leadingSpaces.length,
                    innerEndOffset: leadingSpaces.length + unwrapped.length,
                };
            }
            return { changed: false };
        }

        if (action === 'lowercase') {
            if (core === '') return { changed: false };
            const lowered = core.toLocaleLowerCase('es');
            return {
                changed: true,
                replacement: leadingSpaces + lowered + trailingSpaces,
                innerStartOffset: leadingSpaces.length,
                innerEndOffset: leadingSpaces.length + lowered.length,
            };
        }

        return { changed: false };
    }

    function setSelectionRangeOffsets(el, startOffset, endOffset) {
        const sel = window.getSelection();
        if (!sel) return;
        const findPos = (offset) => {
            let remaining = Math.max(0, offset);
            const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
            let node;
            let lastNode = null;
            while ((node = walker.nextNode())) {
                lastNode = node;
                const len = (node.nodeValue || '').length;
                if (remaining <= len) {
                    return { node, offset: remaining };
                }
                remaining -= len;
            }
            if (lastNode) {
                return { node: lastNode, offset: (lastNode.nodeValue || '').length };
            }
            return { node: el, offset: 0 };
        };

        const startPos = findPos(startOffset);
        const endPos   = findPos(endOffset);
        const range = document.createRange();
        range.setStart(startPos.node, startPos.offset);
        range.setEnd(endPos.node, endPos.offset);
        sel.removeAllRanges();
        sel.addRange(range);
    }

    function applyFormatAction(action, targetSnapshot = null) {
        const target = targetSnapshot || captureEditorContextTarget();
        if (!target) return;

        if (target.source === 'preview' && target.slideEditor && document.contains(target.slideEditor.el)) {
            const el = target.slideEditor.el;
            const raw = getEditableRawText(el);
            const start = Math.max(0, Math.min(raw.length, target.start));
            const end   = Math.max(start, Math.min(raw.length, target.end));
            const res = computeFormattedSelection(raw.slice(start, end), action);
            if (!res.changed) return;

            flushTypingHistorySnapshot();
            const nextRaw = raw.slice(0, start) + res.replacement + raw.slice(end);
            target.slideEditor.applyEdit(nextRaw, start + res.innerEndOffset);
            pushLyricsHistory();
            el.focus({ preventScroll: true });
            setSelectionRangeOffsets(el, start + res.innerStartOffset, start + res.innerEndOffset);
            return;
        }

        const taTarget = target.textareaTarget || getActiveTextareaTarget();
        if (!taTarget || !taTarget.el || !document.contains(taTarget.el)) return;
        const ta    = taTarget.el;
        const value = ta.value;
        const start = Math.max(0, Math.min(value.length, target.start));
        const end   = Math.max(start, Math.min(value.length, target.end));
        const res = computeFormattedSelection(value.slice(start, end), action);
        if (!res.changed) return;

        flushTypingHistorySnapshot();
        const selectStart = start + res.innerStartOffset;
        const selectEnd   = start + res.innerEndOffset;

        const prevScrollTop = ta.scrollTop;
        ta.focus({ preventScroll: true });
        if (typeof ta.setRangeText === 'function') {
            ta.setRangeText(res.replacement, start, end, 'select');
        } else {
            ta.value = value.slice(0, start) + res.replacement + value.slice(end);
        }
        ta.setSelectionRange(selectStart, selectEnd);
        ta.scrollTop = prevScrollTop;
        requestAnimationFrame(() => {
            ta.scrollTop = prevScrollTop;
        });
        syncActiveTextareaAfterEdit(taTarget, false);
        pushLyricsHistory();
    }

    function isUsingPreviewEditor() {
        return Boolean(
            activeSlideEditor
            && document.contains(activeSlideEditor.el)
            && (document.activeElement === activeSlideEditor.el || lastFormatSource === 'preview')
        );
    }

    async function applyClipboardAction(action, targetSnapshot = null) {
        const target = targetSnapshot || captureEditorContextTarget();
        if (!target) return;

        const usePreview = target.source === 'preview'
            && target.slideEditor
            && document.contains(target.slideEditor.el);
        const taTarget = !usePreview ? (target.textareaTarget || getActiveTextareaTarget()) : null;
        const ta       = taTarget?.el && document.contains(taTarget.el) ? taTarget.el : null;

        if (action === 'copy' || action === 'cut') {
            const selectedText = target.text || '';
            if (!selectedText) return;

            copyTextToClipboard(selectedText);

            if (action === 'copy') {
                if (usePreview) {
                    const el = target.slideEditor.el;
                    el.focus({ preventScroll: true });
                    setSelectionRangeOffsets(el, target.start, target.end);
                } else if (ta) {
                    const prevScrollTop = ta.scrollTop;
                    ta.focus({ preventScroll: true });
                    ta.setSelectionRange(target.start, target.end);
                    ta.scrollTop = prevScrollTop;
                }
                return;
            }

            // Cut: eliminar exactamente el rango capturado y registrar en historial
            flushTypingHistorySnapshot();
            if (usePreview) {
                const el = target.slideEditor.el;
                const raw = getEditableRawText(el);
                const start = Math.max(0, Math.min(raw.length, target.start));
                const end   = Math.max(start, Math.min(raw.length, target.end));
                const nextRaw = raw.slice(0, start) + raw.slice(end);
                target.slideEditor.applyEdit(nextRaw, start);
                pushLyricsHistory();
                el.focus({ preventScroll: true });
                setCaretOffset(el, start);
            } else if (ta) {
                const value = ta.value;
                const start = Math.max(0, Math.min(value.length, target.start));
                const end   = Math.max(start, Math.min(value.length, target.end));
                const prevScrollTop = ta.scrollTop;
                ta.focus({ preventScroll: true });
                if (typeof ta.setRangeText === 'function') {
                    ta.setRangeText('', start, end, 'end');
                } else {
                    ta.value = value.slice(0, start) + value.slice(end);
                }
                ta.setSelectionRange(start, start);
                ta.scrollTop = prevScrollTop;
                requestAnimationFrame(() => {
                    ta.scrollTop = prevScrollTop;
                });
                syncActiveTextareaAfterEdit(taTarget, false);
                pushLyricsHistory();
            }
            return;
        }

        if (action === 'paste') {
            let clipText = '';
            if (window.isSecureContext && navigator.clipboard?.readText) {
                try {
                    clipText = await navigator.clipboard.readText();
                } catch {
                    clipText = '';
                }
            }
            if (!clipText && internalClipboardText) {
                clipText = internalClipboardText;
            }
            if (!clipText) {
                if (usePreview) {
                    const el = target.slideEditor.el;
                    el.focus({ preventScroll: true });
                    setSelectionRangeOffsets(el, target.start, target.end);
                } else if (ta) {
                    const prevScrollTop = ta.scrollTop;
                    ta.focus({ preventScroll: true });
                    ta.setSelectionRange(target.start, target.end);
                    ta.scrollTop = prevScrollTop;
                }
                try { document.execCommand('paste'); } catch {}
                return;
            }

            flushTypingHistorySnapshot();
            if (usePreview) {
                const el = target.slideEditor.el;
                const pasted = clipText.replace(/\r\n?/g, '\n').replace(/\n{2,}/g, '\n');
                const raw = getEditableRawText(el);
                const start = Math.max(0, Math.min(raw.length, target.start));
                const end   = Math.max(start, Math.min(raw.length, target.end));
                const nextRaw = raw.slice(0, start) + pasted + raw.slice(end);
                target.slideEditor.applyEdit(nextRaw, start + pasted.length);
                pushLyricsHistory();
                el.focus({ preventScroll: true });
                setCaretOffset(el, start + pasted.length);
            } else if (ta) {
                const value = ta.value;
                const start = Math.max(0, Math.min(value.length, target.start));
                const end   = Math.max(start, Math.min(value.length, target.end));
                const pasted = clipText.replace(/\r\n?/g, '\n');
                const prevScrollTop = ta.scrollTop;
                ta.focus({ preventScroll: true });
                if (typeof ta.setRangeText === 'function') {
                    ta.setRangeText(pasted, start, end, 'end');
                } else {
                    ta.value = value.slice(0, start) + pasted + value.slice(end);
                }
                const caretPos = start + pasted.length;
                ta.setSelectionRange(caretPos, caretPos);
                ta.scrollTop = prevScrollTop;
                requestAnimationFrame(() => {
                    ta.scrollTop = prevScrollTop;
                });
                syncActiveTextareaAfterEdit(taTarget, true);
                pushLyricsHistory();
            }
        }
    }

    function applySlideContextAction(action, targetSnapshot = null) {
        const target = targetSnapshot || captureEditorContextTarget();
        const idx = target && typeof target.slideIndex === 'number' ? target.slideIndex : -1;
        if (idx < 0 || idx >= currentPreviewBlocks.length) return;

        const prevPreviewScrollTop  = liveSlidesGrid ? liveSlidesGrid.scrollTop : 0;
        const activeTa              = getActiveTextareaTarget()?.el || null;
        const prevTextareaScrollTop = activeTa ? activeTa.scrollTop : 0;
        const prevWindowScrollX     = window.scrollX;
        const prevWindowScrollY     = window.scrollY;

        flushTypingHistorySnapshot();

        let focusIdx = idx;
        if (action === 'move-up') {
            if (idx <= 0) return;
            const neighbor = currentPreviewBlocks[idx - 1];
            const current  = currentPreviewBlocks[idx];
            if (isMixSelected() && neighbor && current && neighbor.mixItemIndex !== current.mixItemIndex) {
                current.mixItemIndex = neighbor.mixItemIndex;
                current.songTitle    = neighbor.songTitle;
            }
            [currentPreviewBlocks[idx - 1], currentPreviewBlocks[idx]] = [currentPreviewBlocks[idx], currentPreviewBlocks[idx - 1]];
            focusIdx = idx - 1;
        } else if (action === 'move-down') {
            if (idx >= currentPreviewBlocks.length - 1) return;
            const neighbor = currentPreviewBlocks[idx + 1];
            const current  = currentPreviewBlocks[idx];
            if (isMixSelected() && neighbor && current && neighbor.mixItemIndex !== current.mixItemIndex) {
                current.mixItemIndex = neighbor.mixItemIndex;
                current.songTitle    = neighbor.songTitle;
            }
            [currentPreviewBlocks[idx + 1], currentPreviewBlocks[idx]] = [currentPreviewBlocks[idx], currentPreviewBlocks[idx + 1]];
            focusIdx = idx + 1;
        } else if (action === 'duplicate') {
            const orig = currentPreviewBlocks[idx];
            const clone = {
                ...orig,
                lines: [...(orig.lines || [])],
            };
            currentPreviewBlocks.splice(idx + 1, 0, clone);
            focusIdx = idx + 1;
        } else if (action === 'delete') {
            currentPreviewBlocks.splice(idx, 1);
            focusIdx = Math.min(idx, currentPreviewBlocks.length - 1);
        } else {
            return;
        }

        syncPreviewBlocksToTextarea();
        pushLyricsHistory();
        renderLiveSlidesPreview(true, { preserveBlocks: true, skipAutoScroll: true });

        if (liveSlidesGrid) liveSlidesGrid.scrollTop = prevPreviewScrollTop;
        if (activeTa) activeTa.scrollTop = prevTextareaScrollTop;

        requestAnimationFrame(() => {
            if (liveSlidesGrid) {
                liveSlidesGrid.scrollTop = prevPreviewScrollTop;
                const cards = liveSlidesGrid.querySelectorAll('.hm-preview-slide-card');
                cards.forEach((c, i) => c.classList.toggle('is-active', i === focusIdx));
                lastActivePreviewIdx = focusIdx;
                if (target?.source === 'preview' && focusIdx >= 0 && cards[focusIdx]) {
                    const editableEl = cards[focusIdx].querySelector('.hm-preview-lyrics[contenteditable="true"]');
                    editableEl?.focus({ preventScroll: true });
                }
            }
            if (activeTa) activeTa.scrollTop = prevTextareaScrollTop;
            window.scrollTo(prevWindowScrollX, prevWindowScrollY);
        });
    }

    function hideEditorContextMenu() {
        editorContextMenu?.classList.add('d-none');
    }

    function hideMixAddSlideMenu() {
        mixAddSlideMenu?.classList.add('d-none');
    }

    function showEditorContextMenu(e) {
        if (!editorContextMenu || !isDesktopPreviewLayout()) return;
        e.preventDefault();
        hideMixAddSlideMenu();
        savedContextTarget = captureEditorContextTarget();
        const hasSelection = Boolean(savedContextTarget && savedContextTarget.text.length > 0);
        const slideIdx     = savedContextTarget && typeof savedContextTarget.slideIndex === 'number'
            ? savedContextTarget.slideIndex
            : -1;
        const totalSlides  = currentPreviewBlocks.length;

        editorContextMenu.querySelectorAll('[data-clipboard-action="copy"], [data-clipboard-action="cut"]').forEach(btn => {
            btn.disabled = !hasSelection;
        });
        editorContextMenu.querySelectorAll('[data-slide-action="move-up"]').forEach(btn => {
            btn.disabled = slideIdx <= 0;
        });
        editorContextMenu.querySelectorAll('[data-slide-action="move-down"]').forEach(btn => {
            btn.disabled = slideIdx < 0 || slideIdx >= totalSlides - 1;
        });
        editorContextMenu.querySelectorAll('[data-slide-action="duplicate"], [data-slide-action="delete"]').forEach(btn => {
            btn.disabled = slideIdx < 0;
        });

        updateHistoryButtonsState();
        editorContextMenu.classList.remove('d-none');
        editorContextMenu.style.left = '0px';
        editorContextMenu.style.top  = '0px';
        const rect = editorContextMenu.getBoundingClientRect();
        const maxLeft = Math.max(8, window.innerWidth - rect.width - 8);
        const maxTop  = Math.max(8, window.innerHeight - rect.height - 8);
        editorContextMenu.style.left = `${Math.min(e.clientX, maxLeft)}px`;
        editorContextMenu.style.top  = `${Math.min(e.clientY, maxTop)}px`;
    }

    lyricsTextarea?.addEventListener('focus', () => {
        activeSlideEditor = null;
        lastFormatSource = 'textarea';
    });

    lyricsTextarea?.addEventListener('contextmenu', (e) => {
        if (!isDesktopPreviewLayout() || isMixSelected()) return;
        activeSlideEditor = null;
        lastFormatSource = 'textarea';
        showEditorContextMenu(e);
    });

    formatToolbarCol?.querySelectorAll('[data-format-action]').forEach(btn => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => applyFormatAction(btn.dataset.formatAction));
    });

    editorContextMenu?.querySelectorAll('[data-history-action]').forEach(btn => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => {
            const action = btn.dataset.historyAction;
            savedContextTarget = null;
            hideEditorContextMenu();
            if (action === 'redo') {
                redoLyricsChange();
            } else {
                undoLyricsChange();
            }
        });
    });

    editorContextMenu?.querySelectorAll('[data-slide-action]').forEach(btn => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => {
            const action = btn.dataset.slideAction;
            const target = savedContextTarget;
            savedContextTarget = null;
            hideEditorContextMenu();
            applySlideContextAction(action, target);
        });
    });

    editorContextMenu?.querySelectorAll('[data-format-action]').forEach(btn => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => {
            const action = btn.dataset.formatAction;
            const target = savedContextTarget;
            savedContextTarget = null;
            hideEditorContextMenu();
            applyFormatAction(action, target);
        });
    });

    editorContextMenu?.querySelectorAll('[data-clipboard-action]').forEach(btn => {
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => {
            const action = btn.dataset.clipboardAction;
            const target = savedContextTarget;
            savedContextTarget = null;
            hideEditorContextMenu();
            applyClipboardAction(action, target);
        });
    });

    document.addEventListener('click', (e) => {
        if (editorContextMenu && !editorContextMenu.classList.contains('d-none') && !editorContextMenu.contains(e.target)) {
            savedContextTarget = null;
            hideEditorContextMenu();
        }
        if (mixAddSlideMenu && !mixAddSlideMenu.classList.contains('d-none')
            && !mixAddSlideMenu.contains(e.target)
            && (!btnAddPreviewSlide || !btnAddPreviewSlide.contains(e.target))) {
            hideMixAddSlideMenu();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            savedContextTarget = null;
            hideEditorContextMenu();
            hideMixAddSlideMenu();
            return;
        }

        if (!(e.metaKey || e.ctrlKey) || e.altKey) return;
        const key = String(e.key || '').toLowerCase();
        const isUndo = key === 'z' && !e.shiftKey;
        const isRedo = (key === 'z' && e.shiftKey) || (key === 'y' && !e.metaKey);
        if (!isUndo && !isRedo) return;

        const activeEl = document.activeElement;
        const inEditor = activeEl === lyricsTextarea
            || (liveSlidesGrid && liveSlidesGrid.contains(activeEl))
            || (isMixSelected() && mixList && mixList.contains(activeEl) && activeEl?.tagName === 'TEXTAREA');
        const inOtherField = activeEl && !inEditor && (
            activeEl.tagName === 'INPUT'
            || activeEl.tagName === 'TEXTAREA'
            || activeEl.tagName === 'SELECT'
            || activeEl.isContentEditable
        );
        if (inOtherField) return;

        e.preventDefault();
        if (isUndo) {
            undoLyricsChange();
        } else {
            redoLyricsChange();
        }
    });
    window.addEventListener('scroll', () => {
        hideEditorContextMenu();
        hideMixAddSlideMenu();
    }, true);
    window.addEventListener('resize', () => {
        hideEditorContextMenu();
        hideMixAddSlideMenu();
    });

    // 3b. Vista previa automática de diapositivas en vivo (con cálculo real del porte de letra)
    function getPreviewStyleConfig() {
        let saved = null;
        try {
            const raw = localStorage.getItem('himnario_projector_prefs_u<?= (int) (\App\Core\Auth::id() ?? 0) ?>');
            if (raw) saved = JSON.parse(raw);
        } catch {}
        const bg     = saved?.bg_color || projectorConfig.bg_color || '#0f172a';
        const text   = saved?.text_color || projectorConfig.text_color || '#f8fafc';
        const accent = (saved?.accent_color && /^#[0-9a-f]{6}$/i.test(saved.accent_color))
            ? saved.accent_color
            : ((projectorConfig.accent_color && /^#[0-9a-f]{6}$/i.test(projectorConfig.accent_color))
                ? projectorConfig.accent_color
                : computePreviewAccent(bg));
        const font   = Number(saved?.font_size) || Number(projectorConfig.font_size) || 68;
        return { bg, text, accent, font };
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

    function parseSlideHeaderTag(inner) {
        const trimmed = String(inner || '').trim();
        if (trimmed === '') return { section: '', duration: null };
        const pureMatch = trimmed.match(/^(\d{1,4})\s*s$/i);
        if (pureMatch) {
            const secs = parseInt(pureMatch[1], 10);
            return { section: '', duration: (secs >= 1 && secs <= 3600) ? secs : null };
        }
        const pipeMatch = trimmed.match(/^(.+?)\s*\|\s*(\d{1,4})\s*s$/i);
        if (pipeMatch) {
            const secs = parseInt(pipeMatch[2], 10);
            return {
                section: pipeMatch[1].trim().toUpperCase(),
                duration: (secs >= 1 && secs <= 3600) ? secs : null,
            };
        }
        return { section: trimmed.toUpperCase(), duration: null };
    }

    function applyDurationToBlockRaw(rawBlock, newDuration) {
        const normalized = String(rawBlock || '').replace(/\r\n?/g, '\n');
        const rawLines   = normalized.split('\n');
        const cleanDur   = (newDuration !== null && newDuration !== '' && Number.isFinite(Number(newDuration)))
            ? Math.min(3600, Math.max(0, Math.round(Number(newDuration))))
            : 0;
        const effectiveDur = cleanDur >= 1 ? cleanDur : null;

        let section   = '';
        let bodyLines = rawLines;
        if (rawLines.length > 0) {
            const secMatch = rawLines[0].trim().match(/^\[(.+)\]$/);
            if (secMatch) {
                section   = parseSlideHeaderTag(secMatch[1]).section;
                bodyLines = rawLines.slice(1);
            }
        }

        let headerLine = '';
        if (section !== '' && effectiveDur !== null) {
            headerLine = `[${section} | ${effectiveDur}s]`;
        } else if (section !== '') {
            headerLine = `[${section}]`;
        } else if (effectiveDur !== null) {
            headerLine = `[${effectiveDur}s]`;
        }

        if (headerLine !== '') {
            return bodyLines.length > 0 ? `${headerLine}\n${bodyLines.join('\n')}` : headerLine;
        }
        return bodyLines.join('\n');
    }

    function parseSingleSlideBlock(rawBlock) {
        const normalized = String(rawBlock || '').replace(/\r\n?/g, '\n');
        const rawLines = normalized.split('\n').map(l => l.trim()).filter(Boolean);
        let section = '';
        let duration = null;
        const lines = [...rawLines];
        if (lines.length > 0) {
            const secMatch = lines[0].match(/^\[(.+)\]$/);
            if (secMatch) {
                const parsedTag = parseSlideHeaderTag(secMatch[1]);
                section  = parsedTag.section;
                duration = parsedTag.duration;
                lines.shift();
            }
        }
        return {
            raw: normalized,
            section,
            duration,
            lines,
            text: lines.join('\n'),
        };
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
            let duration = null;
            const lines = [...rawLines];
            const secMatch = lines[0].match(/^\[(.+)\]$/);
            if (secMatch) {
                const parsedTag = parseSlideHeaderTag(secMatch[1]);
                section  = parsedTag.section;
                duration = parsedTag.duration;
                lines.shift();
            }
            if (lines.length === 0 && section === '' && duration === null) continue;
            blocks.push({ start, end, raw: rawLines.join('\n'), section, duration, lines, text: lines.join('\n') });
        }
        return blocks;
    }

    // Formateo inmediato en vivo dentro de cada diapositiva editable (escritorio):
    // interpreta [TÍTULO] en la primera línea y /slash/ al instante conservando el cursor
    function formatEditableSlideHtml(rawText) {
        const normalized = String(rawText || '').replace(/\r\n?/g, '\n');
        if (normalized === '') return '';
        const lines = normalized.split('\n');
        const formattedLines = lines.map((line, lineIdx) => {
            if (lineIdx === 0 && /^\[.+\]$/.test(line.trim())) {
                return `<span class="hm-preview-edit-heading">${escapeHtml(line)}</span>`;
            }
            return escapeHtml(line).replace(/(\/+)/g, '<span class="stage-slash">$1</span>');
        });
        let html = formattedLines.join('\n');
        if (normalized.endsWith('\n')) {
            html += '<br data-trailing-br="1">';
        }
        return html;
    }

    function getEditableRawText(el) {
        let result = '';
        function walk(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                result += node.nodeValue || '';
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            const tag = node.tagName;
            if (tag === 'BR') {
                if (!node.hasAttribute('data-trailing-br')) {
                    result += '\n';
                }
                return;
            }
            const isBlock = tag === 'DIV' || tag === 'P';
            if (isBlock && result.length > 0 && !result.endsWith('\n')) {
                result += '\n';
            }
            node.childNodes.forEach(walk);
        }
        el.childNodes.forEach(walk);
        return result.replace(/\r\n?/g, '\n');
    }

    function getCaretOffset(el) {
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return 0;
        const range = sel.getRangeAt(0);
        if (!el.contains(range.endContainer)) return 0;
        const preRange = range.cloneRange();
        preRange.selectNodeContents(el);
        preRange.setEnd(range.endContainer, range.endOffset);
        const tmp = document.createElement('div');
        tmp.appendChild(preRange.cloneContents());
        return getEditableRawText(tmp).length;
    }

    function setCaretOffset(el, targetOffset) {
        const sel = window.getSelection();
        if (!sel) return;
        const range = document.createRange();
        let remaining = Math.max(0, targetOffset);
        const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
        let node;
        let lastTextNode = null;
        while ((node = walker.nextNode())) {
            lastTextNode = node;
            const len = (node.nodeValue || '').length;
            if (remaining <= len) {
                range.setStart(node, remaining);
                range.collapse(true);
                sel.removeAllRanges();
                sel.addRange(range);
                return;
            }
            remaining -= len;
        }
        if (lastTextNode) {
            range.setStart(lastTextNode, (lastTextNode.nodeValue || '').length);
        } else {
            range.selectNodeContents(el);
            range.collapse(false);
        }
        range.collapse(true);
        sel.removeAllRanges();
        sel.addRange(range);
    }

    function getSelectionOffsets(el) {
        const sel = window.getSelection();
        if (!sel || sel.rangeCount === 0) return { start: 0, end: 0 };
        const range = sel.getRangeAt(0);
        if (!el.contains(range.startContainer) || !el.contains(range.endContainer)) {
            return { start: 0, end: 0 };
        }
        const startRange = range.cloneRange();
        startRange.selectNodeContents(el);
        startRange.setEnd(range.startContainer, range.startOffset);
        const startTmp = document.createElement('div');
        startTmp.appendChild(startRange.cloneContents());

        const endRange = range.cloneRange();
        endRange.selectNodeContents(el);
        endRange.setEnd(range.endContainer, range.endOffset);
        const endTmp = document.createElement('div');
        endTmp.appendChild(endRange.cloneContents());

        return {
            start: getEditableRawText(startTmp).length,
            end: getEditableRawText(endTmp).length,
        };
    }

    let lastRenderedLyrics = null;
    let currentPreviewBlocks = [];
    let draggedSlideIdx = null;
    let lastActivePreviewIdx = -1;

    function updatePreviewCountBadge() {
        if (!previewSlidesCount) return;
        previewSlidesCount.textContent = currentPreviewBlocks.length === 1
            ? '1 diapositiva'
            : `${currentPreviewBlocks.length} diapositivas`;
    }

    function buildSlideMetaLabelHtml(block, idx) {
        if (block.isMixSlide) {
            return `#${idx + 1} · ${escapeHtml(block.songTitle)}${block.section ? ' · ' + escapeHtml(block.section) : ''}`;
        }
        return `#${idx + 1}${block.section ? ' · ' + escapeHtml(block.section) : ''} <span class="text-muted fw-normal">(${block.lines.length} ${block.lines.length === 1 ? 'línea' : 'líneas'})</span>`;
    }

    function syncPreviewBlocksToTextarea() {
        if (isMixSelected()) {
            const perSongRaws = mixItems.map(() => []);
            const perSongOffsets = mixItems.map(() => 0);

            currentPreviewBlocks.forEach(block => {
                const mIdx = Number(block.mixItemIndex);
                if (!Number.isInteger(mIdx) || mIdx < 0 || mIdx >= mixItems.length) return;
                const clean = String(block.raw || '').replace(/\r\n?/g, '\n').replace(/\n{2,}/g, '\n').trim();
                if (clean !== '') {
                    block.start = perSongOffsets[mIdx];
                    block.end   = perSongOffsets[mIdx] + clean.length;
                    perSongOffsets[mIdx] += clean.length + 2;
                    perSongRaws[mIdx].push(clean);
                } else {
                    block.start = perSongOffsets[mIdx];
                    block.end   = perSongOffsets[mIdx];
                }
            });

            mixItems.forEach((item, mIdx) => {
                const nextContent = perSongRaws[mIdx].join('\n\n');
                item.contenido = nextContent;
                const mixCard = mixList?.querySelector(`.hm-mix-card[data-index="${mIdx}"]`);
                const ta = mixCard?.querySelector('.mix-item-content-input');
                const infoEl = mixCard?.querySelector('.mix-item-limit-info');
                if (ta && ta.value !== nextContent) {
                    const prevScroll = ta.scrollTop;
                    ta.value = nextContent;
                    ta.scrollTop = prevScroll;
                }
                if (ta && infoEl) {
                    updateMixTextareaLimitInfo(ta, infoEl);
                }
            });

            lastRenderedLyrics = 'MIX::' + JSON.stringify(mixItems.map(i => [i.titulo || '', i.contenido || '']));
            updatePreviewCountBadge();
            return;
        }

        if (!lyricsTextarea) return;
        const nonEmptyRaws = [];
        let cursorOffset = 0;

        currentPreviewBlocks.forEach(block => {
            const clean = String(block.raw || '').replace(/\r\n?/g, '\n').replace(/\n{2,}/g, '\n').trim();
            if (clean !== '') {
                block.start = cursorOffset;
                block.end   = cursorOffset + clean.length;
                cursorOffset += clean.length + 2;
                nonEmptyRaws.push(clean);
            } else {
                block.start = cursorOffset;
                block.end   = cursorOffset;
            }
        });

        const newText = nonEmptyRaws.join('\n\n');
        lyricsTextarea.value = newText;
        lastRenderedLyrics = 'SONG::' + newText;
        updatePreviewCountBadge();
        updateLineLimitFeedback(false);
        updateStructureFeedback();
    }

    function deletePreviewSlide(index) {
        if (index < 0 || index >= currentPreviewBlocks.length) return;
        const prevPreviewScrollTop = liveSlidesGrid ? liveSlidesGrid.scrollTop : 0;
        flushTypingHistorySnapshot();
        currentPreviewBlocks.splice(index, 1);
        syncPreviewBlocksToTextarea();
        pushLyricsHistory();
        renderLiveSlidesPreview(true, { preserveBlocks: true, skipAutoScroll: true });
        if (liveSlidesGrid) {
            liveSlidesGrid.scrollTop = prevPreviewScrollTop;
            requestAnimationFrame(() => {
                liveSlidesGrid.scrollTop = prevPreviewScrollTop;
            });
        }
    }

    function showMixAddSlideMenu() {
        if (!mixAddSlideMenu || !btnAddPreviewSlide || !isDesktopPreviewLayout()) return;
        if (!mixAddSlideMenu.classList.contains('d-none')) {
            hideMixAddSlideMenu();
            return;
        }

        const itemsHtml = mixItems.map((item, idx) => {
            const title = String(item.titulo || '').trim() || `Alabanza #${idx + 1}`;
            return `
                <button type="button" class="dropdown-item" role="menuitem" data-mix-target-index="${idx}">
                    <span class="badge bg-dark rounded-pill flex-shrink-0">#${idx + 1}</span>
                    <span class="text-truncate" style="max-width: 220px;">${escapeHtml(title)}</span>
                </button>
            `;
        }).join('');

        mixAddSlideMenu.innerHTML = `
            <div class="px-2 py-1 small fw-semibold text-muted" style="font-size: 0.74rem;">Agregar al final de:</div>
            <hr class="dropdown-divider my-1">
            ${itemsHtml}
        `;

        mixAddSlideMenu.querySelectorAll('[data-mix-target-index]').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetIdx = parseInt(btn.dataset.mixTargetIndex || '0', 10);
                hideMixAddSlideMenu();
                addBlankPreviewSlide(targetIdx);
            });
        });

        mixAddSlideMenu.classList.remove('d-none');
        mixAddSlideMenu.style.left = '0px';
        mixAddSlideMenu.style.top  = '0px';
        const btnRect  = btnAddPreviewSlide.getBoundingClientRect();
        const menuRect = mixAddSlideMenu.getBoundingClientRect();
        const preferredLeft = btnRect.right - menuRect.width;
        const maxLeft = Math.max(8, window.innerWidth - menuRect.width - 8);
        const left    = Math.max(8, Math.min(preferredLeft, maxLeft));
        const maxTop  = Math.max(8, window.innerHeight - menuRect.height - 8);
        const top     = Math.min(btnRect.bottom + 6, maxTop);
        mixAddSlideMenu.style.left = `${left}px`;
        mixAddSlideMenu.style.top  = `${top}px`;
    }

    function handleAddPreviewSlideClick(e) {
        e?.stopPropagation();
        if (!isDesktopPreviewLayout()) return;
        hideEditorContextMenu();

        if (isMixSelected() && mixItems.length > 1) {
            showMixAddSlideMenu();
            return;
        }

        hideMixAddSlideMenu();
        addBlankPreviewSlide(isMixSelected() ? 0 : null);
    }

    function addBlankPreviewSlide(explicitMixIdx = null) {
        if (!isDesktopPreviewLayout()) return;

        if (isMixSelected()) {
            flushTypingHistorySnapshot();
            if (mixItems.length === 0) {
                mixItems.push({ id: 0, codigo: '', titulo: '', tono: '', contenido: '' });
                renderMixList(null, { skipPreviewRender: true });
            }

            const targetMixIdx = (Number.isInteger(explicitMixIdx) && explicitMixIdx >= 0 && explicitMixIdx < mixItems.length)
                ? explicitMixIdx
                : (mixItems.length - 1);

            const songTitle = String(mixItems[targetMixIdx].titulo || '').trim() || `Alabanza #${targetMixIdx + 1}`;
            let insertAt = 0;
            for (let i = currentPreviewBlocks.length - 1; i >= 0; i--) {
                if (Number(currentPreviewBlocks[i].mixItemIndex) <= targetMixIdx) {
                    insertAt = i + 1;
                    break;
                }
            }

            const curLen = (mixItems[targetMixIdx].contenido || '').length;
            currentPreviewBlocks.splice(insertAt, 0, {
                start: curLen,
                end: curLen,
                raw: '',
                section: '',
                lines: [],
                text: '',
                isBlank: true,
                isMixSlide: true,
                mixItemIndex: targetMixIdx,
                songTitle,
            });
            renderLiveSlidesPreview(true, { preserveBlocks: true, skipAutoScroll: true });
            requestAnimationFrame(() => {
                const cards = liveSlidesGrid?.querySelectorAll('.hm-preview-slide-card');
                const newCard = cards?.[insertAt];
                if (!newCard) return;
                scrollPreviewCardInsideGrid(newCard);
                const editableEl = newCard.querySelector('.hm-preview-lyrics[contenteditable="true"]');
                editableEl?.focus();
                lastActivePreviewIdx = insertAt;
                cards.forEach((c, i) => c.classList.toggle('is-active', i === insertAt));
            });
            return;
        }

        const newIdx = currentPreviewBlocks.length;
        currentPreviewBlocks.push({
            start: lyricsTextarea ? lyricsTextarea.value.length : 0,
            end: lyricsTextarea ? lyricsTextarea.value.length : 0,
            raw: '',
            section: '',
            lines: [],
            text: '',
            isBlank: true,
        });
        renderLiveSlidesPreview(true, { preserveBlocks: true, skipAutoScroll: true });
        requestAnimationFrame(() => {
            const cards = liveSlidesGrid?.querySelectorAll('.hm-preview-slide-card');
            const newCard = cards?.[newIdx];
            if (!newCard) return;
            scrollPreviewCardInsideGrid(newCard);
            const editableEl = newCard.querySelector('.hm-preview-lyrics[contenteditable="true"]');
            editableEl?.focus();
            lastActivePreviewIdx = newIdx;
            cards.forEach((c, i) => c.classList.toggle('is-active', i === newIdx));
        });
    }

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
    }

    function highlightActivePreviewSlide() {
        if (!liveSlidesGrid) return;
        let activeIdx = -1;

        if (isMixSelected()) {
            if (activeMixEditor && document.contains(activeMixEditor.el)) {
                const pos = activeMixEditor.el.selectionStart || 0;
                currentPreviewBlocks.forEach((b, idx) => {
                    if (Number(b.mixItemIndex) === activeMixEditor.mixIndex && pos >= b.start && pos <= b.end) {
                        activeIdx = idx;
                    }
                });
            }
        } else {
            if (!lyricsTextarea) return;
            const pos = lyricsTextarea.selectionStart || 0;
            currentPreviewBlocks.forEach((b, idx) => {
                if (pos >= b.start && pos <= b.end) activeIdx = idx;
            });
        }

        const allowAutoScroll = isDesktopPreviewLayout();
        liveSlidesGrid.querySelectorAll('.hm-preview-slide-card').forEach((card, idx) => {
            const isActive = idx === activeIdx;
            card.classList.toggle('is-active', isActive);
            if (allowAutoScroll && isActive && activeIdx !== lastActivePreviewIdx) {
                scrollPreviewCardInsideGrid(card);
            }
        });
        lastActivePreviewIdx = activeIdx;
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

    function renderLiveSlidesPreview(force = false, options = {}) {
        if (!liveSlidesGrid) return;
        const mixMode = isMixSelected();
        const desktopInteractive = isDesktopPreviewLayout();
        const signature = mixMode
            ? 'MIX::' + JSON.stringify(mixItems.map(i => [i.titulo || '', i.contenido || '']))
            : 'SONG::' + (lyricsTextarea?.value || '');

        if (!force && signature === lastRenderedLyrics) {
            if (!options.skipAutoScroll) highlightActivePreviewSlide();
            return;
        }
        lastRenderedLyrics = signature;
        if (!options.preserveBlocks) {
            currentPreviewBlocks = mixMode
                ? buildMixPreviewBlocks()
                : parseLyricsIntoSlideBlocks(lyricsTextarea?.value || '');
        }

        const styleCfg = getPreviewStyleConfig();
        const accent   = styleCfg.accent || computePreviewAccent(styleCfg.bg);

        updatePreviewCountBadge();
        liveSlidesGrid.innerHTML = '';

        if (currentPreviewBlocks.length === 0) {
            liveSlidesGrid.innerHTML = `
                <div class="text-center text-muted small py-4 w-100">
                    <i class="bi bi-easel2 d-block fs-4 mb-1 opacity-50"></i>
                    ${mixMode
                        ? 'Agrega alabanzas al Mix o presiona <strong>+</strong> arriba para comenzar a crear diapositivas.'
                        : (desktopInteractive
                            ? 'Escribe la letra o presiona <strong>+</strong> arriba para agregar una diapositiva en blanco.'
                            : 'Escribe la letra y separa cada diapositiva con una línea vacía para ver cómo quedará en pantalla.')}
                </div>`;
            return;
        }

        currentPreviewBlocks.forEach((block, idx) => {
            const card = document.createElement('div');
            card.className = 'hm-preview-slide-card';
            card.dataset.slideIndex = String(idx);

            if (desktopInteractive) {
                card.draggable = true;
                card.title = 'Haz clic para escribir en la diapositiva o arrastra para reordenar';
            } else {
                card.title = 'Vista previa de la diapositiva';
            }

            const headingHtml = block.section
                ? `<div class="stage-section-heading">${escapeHtml(block.section)}</div>`
                : '';

            const metaLabel = buildSlideMetaLabelHtml(block, idx);

            if (desktopInteractive) {
                card.innerHTML = `
                    <div class="hm-preview-stage is-editable" style="background-color: ${escapeHtml(styleCfg.bg)}; color: ${escapeHtml(styleCfg.text)}; --stage-accent: ${escapeHtml(accent)};">
                        <div class="hm-preview-lyrics" contenteditable="true" spellcheck="false" data-placeholder="Escribe aquí... ([CORO])">${formatEditableSlideHtml(block.raw)}</div>
                    </div>
                    <div class="hm-preview-meta">
                        <div class="d-flex align-items-center gap-1 min-w-0">
                            <span class="hm-preview-drag-handle" title="Arrastra para reordenar"><i class="bi bi-grip-vertical"></i></span>
                            <span class="fw-semibold text-truncate hm-preview-meta-label">${metaLabel}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <label class="hm-preview-time-wrap" title="Tiempo automático en segundos (vacío = usar tiempo por defecto)">
                                <i class="bi bi-stopwatch"></i>
                                <input type="number"
                                       class="hm-preview-time-input"
                                       min="0"
                                       max="3600"
                                       step="1"
                                       inputmode="numeric"
                                       placeholder="—"
                                       aria-label="Segundos para diapositiva ${idx + 1}"
                                       value="${block.duration ? String(block.duration) : ''}">
                                <span class="hm-preview-time-unit">s</span>
                            </label>
                            <button type="button" class="hm-preview-delete-btn" title="Eliminar diapositiva" aria-label="Eliminar diapositiva">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                `;

                const stageEl     = card.querySelector('.hm-preview-stage');
                const lyricsEl    = card.querySelector('.hm-preview-lyrics');
                const metaLabelEl = card.querySelector('.hm-preview-meta-label');
                const timeWrapEl  = card.querySelector('.hm-preview-time-wrap');
                const timeInput   = card.querySelector('.hm-preview-time-input');
                const deleteBtn   = card.querySelector('.hm-preview-delete-btn');

                const applyInlineSlideEdit = (nextRaw, nextCaret) => {
                    const sanitized = String(nextRaw || '').replace(/\r\n?/g, '\n').replace(/\n{2,}/g, '\n');
                    const parsed = parseSingleSlideBlock(sanitized);
                    block.raw      = sanitized;
                    block.section  = parsed.section;
                    block.duration = parsed.duration;
                    block.lines    = parsed.lines;
                    block.text     = parsed.text;
                    block.isBlank  = sanitized.trim() === '';

                    lyricsEl.innerHTML = formatEditableSlideHtml(sanitized);
                    setCaretOffset(lyricsEl, Math.min(nextCaret, sanitized.length));
                    if (metaLabelEl) {
                        metaLabelEl.innerHTML = buildSlideMetaLabelHtml(block, idx);
                    }
                    if (timeInput && document.activeElement !== timeInput) {
                        timeInput.value = parsed.duration ? String(parsed.duration) : '';
                    }
                    fitPreviewSlideCard(card, styleCfg.font);
                    syncPreviewBlocksToTextarea();
                };

                if (timeWrapEl && timeInput) {
                    ['click', 'mousedown', 'dragstart'].forEach(evName => {
                        timeWrapEl.addEventListener(evName, (e) => e.stopPropagation());
                    });
                    timeInput.addEventListener('focus', () => {
                        card.draggable = false;
                        timeInput.select();
                    });
                    timeInput.addEventListener('blur', () => {
                        card.draggable = true;
                        const v = parseInt(timeInput.value.trim(), 10);
                        if (Number.isNaN(v) || v <= 0) {
                            timeInput.value = '';
                        }
                    });
                    timeInput.addEventListener('keydown', (e) => {
                        if (['-', '+', 'e', 'E', '.', ','].includes(e.key)) {
                            e.preventDefault();
                        }
                    });
                    timeInput.addEventListener('input', () => {
                        const rawVal = timeInput.value.trim();
                        let parsedDur = rawVal === '' ? null : parseInt(rawVal, 10);
                        if (parsedDur !== null && (Number.isNaN(parsedDur) || parsedDur <= 0)) {
                            parsedDur = null;
                        } else if (parsedDur !== null && parsedDur > 3600) {
                            parsedDur = 3600;
                            timeInput.value = '3600';
                        }
                        const nextRaw = applyDurationToBlockRaw(block.raw, parsedDur);
                        const parsed  = parseSingleSlideBlock(nextRaw);
                        block.raw      = nextRaw;
                        block.section  = parsed.section;
                        block.duration = parsed.duration;
                        block.lines    = parsed.lines;
                        block.text     = parsed.text;
                        block.isBlank  = nextRaw.trim() === '';
                        lyricsEl.innerHTML = formatEditableSlideHtml(nextRaw);
                        if (metaLabelEl) {
                            metaLabelEl.innerHTML = buildSlideMetaLabelHtml(block, idx);
                        }
                        fitPreviewSlideCard(card, styleCfg.font);
                        syncPreviewBlocksToTextarea();
                        scheduleTypingHistorySnapshot();
                    });
                }

                stageEl.addEventListener('click', (e) => {
                    if (e.target === stageEl) {
                        lyricsEl.focus();
                        setCaretOffset(lyricsEl, getEditableRawText(lyricsEl).length);
                    }
                });

                lyricsEl.addEventListener('focus', () => {
                    card.draggable = false;
                    activeSlideEditor = { el: lyricsEl, applyEdit: applyInlineSlideEdit, index: idx };
                    lastFormatSource = 'preview';
                    liveSlidesGrid.querySelectorAll('.hm-preview-slide-card').forEach((c, i) => {
                        c.classList.toggle('is-active', i === idx);
                    });
                    lastActivePreviewIdx = idx;
                });

                lyricsEl.addEventListener('blur', () => {
                    card.draggable = true;
                });

                lyricsEl.addEventListener('contextmenu', (e) => {
                    if (!isDesktopPreviewLayout()) return;
                    activeSlideEditor = { el: lyricsEl, applyEdit: applyInlineSlideEdit, index: idx };
                    lastFormatSource = 'preview';
                    showEditorContextMenu(e);
                });

                lyricsEl.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        flushTypingHistorySnapshot();
                        const raw = getEditableRawText(lyricsEl);
                        const { start, end } = getSelectionOffsets(lyricsEl);
                        const nextRaw = raw.slice(0, start) + '\n' + raw.slice(end);
                        applyInlineSlideEdit(nextRaw, start + 1);
                        pushLyricsHistory();
                    }
                });

                lyricsEl.addEventListener('copy', () => {
                    const raw = getEditableRawText(lyricsEl);
                    const { start, end } = getSelectionOffsets(lyricsEl);
                    const selected = raw.slice(start, end);
                    if (selected) internalClipboardText = selected;
                });

                lyricsEl.addEventListener('cut', () => {
                    const raw = getEditableRawText(lyricsEl);
                    const { start, end } = getSelectionOffsets(lyricsEl);
                    const selected = raw.slice(start, end);
                    if (selected) internalClipboardText = selected;
                    flushTypingHistorySnapshot();
                    setTimeout(() => pushLyricsHistory(), 0);
                });

                lyricsEl.addEventListener('paste', (e) => {
                    e.preventDefault();
                    flushTypingHistorySnapshot();
                    const pasted = (e.clipboardData?.getData('text/plain') || '')
                        .replace(/\r\n?/g, '\n')
                        .replace(/\n{2,}/g, '\n');
                    const raw = getEditableRawText(lyricsEl);
                    const { start, end } = getSelectionOffsets(lyricsEl);
                    const nextRaw = raw.slice(0, start) + pasted + raw.slice(end);
                    applyInlineSlideEdit(nextRaw, start + pasted.length);
                    pushLyricsHistory();
                });

                lyricsEl.addEventListener('input', () => {
                    const caret = getCaretOffset(lyricsEl);
                    const raw   = getEditableRawText(lyricsEl);
                    applyInlineSlideEdit(raw, caret);
                    scheduleTypingHistorySnapshot();
                });

                deleteBtn?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    deletePreviewSlide(idx);
                });

                card.addEventListener('dragstart', (e) => {
                    if (document.activeElement === lyricsEl) {
                        e.preventDefault();
                        return;
                    }
                    draggedSlideIdx = idx;
                    card.classList.add('is-dragging');
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', String(idx));
                });

                card.addEventListener('dragover', (e) => {
                    if (draggedSlideIdx === null || draggedSlideIdx === idx) return;
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                    card.classList.add('is-drag-over');
                });

                card.addEventListener('dragleave', () => {
                    card.classList.remove('is-drag-over');
                });

                card.addEventListener('drop', (e) => {
                    e.preventDefault();
                    card.classList.remove('is-drag-over');
                    if (draggedSlideIdx === null || draggedSlideIdx === idx) return;
                    const prevPreviewScrollTop = liveSlidesGrid ? liveSlidesGrid.scrollTop : 0;
                    flushTypingHistorySnapshot();
                    const targetBlock = currentPreviewBlocks[idx];
                    const [moved] = currentPreviewBlocks.splice(draggedSlideIdx, 1);
                    if (isMixSelected() && targetBlock && targetBlock.isMixSlide) {
                        moved.isMixSlide   = true;
                        moved.mixItemIndex = targetBlock.mixItemIndex;
                        moved.songTitle    = targetBlock.songTitle;
                    }
                    currentPreviewBlocks.splice(idx, 0, moved);
                    draggedSlideIdx = null;
                    syncPreviewBlocksToTextarea();
                    pushLyricsHistory();
                    renderLiveSlidesPreview(true, { preserveBlocks: true, skipAutoScroll: true });
                    if (liveSlidesGrid) {
                        liveSlidesGrid.scrollTop = prevPreviewScrollTop;
                        requestAnimationFrame(() => {
                            liveSlidesGrid.scrollTop = prevPreviewScrollTop;
                        });
                    }
                });

                card.addEventListener('dragend', () => {
                    draggedSlideIdx = null;
                    liveSlidesGrid.querySelectorAll('.hm-preview-slide-card').forEach(c => {
                        c.classList.remove('is-dragging', 'is-drag-over');
                    });
                });
            } else {
                card.innerHTML = `
                    <div class="hm-preview-stage" style="background-color: ${escapeHtml(styleCfg.bg)}; color: ${escapeHtml(styleCfg.text)}; --stage-accent: ${escapeHtml(accent)};">
                        <div class="hm-preview-lyrics">${headingHtml}<div>${formatPreviewLyricsHtml(block.text)}</div></div>
                    </div>
                    <div class="hm-preview-meta">
                        <span class="fw-semibold text-truncate">${metaLabel}</span>
                    </div>
                `;

                if (block.isMixSlide && isDesktopPreviewLayout()) {
                    card.addEventListener('click', () => selectPreviewSlide(idx));
                }
            }

            liveSlidesGrid.appendChild(card);
        });

        requestAnimationFrame(() => {
            liveSlidesGrid.querySelectorAll('.hm-preview-slide-card').forEach(card => {
                fitPreviewSlideCard(card, styleCfg.font);
            });
            if (!options.preserveBlocks && !options.skipAutoScroll) {
                highlightActivePreviewSlide();
            }
        });
    }

    btnAddPreviewSlide?.addEventListener('click', handleAddPreviewSlideClick);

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
            if (line.includes('[') && window.HMChords && window.HMChords.hasChords(line)) return line;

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
        if (resultingLine.includes('[') && (e.data.includes('[') || e.data.includes(']') || (window.HMChords && window.HMChords.hasChords(resultingLine)))) {
            if (Array.from(stripChordsForLen(resultingLine)).length <= maxCharsPerLine) return;
        }

        if (Array.from(stripChordsForLen(resultingLine)).length > maxCharsPerLine) {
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

    lyricsTextarea?.addEventListener('input', () => {
        handleLyricsUpdate(true);
        scheduleTypingHistorySnapshot();
    });
    lyricsTextarea?.addEventListener('copy', () => {
        const selected = lyricsTextarea.value.slice(lyricsTextarea.selectionStart, lyricsTextarea.selectionEnd);
        if (selected) internalClipboardText = selected;
    });
    lyricsTextarea?.addEventListener('cut', () => {
        const selected = lyricsTextarea.value.slice(lyricsTextarea.selectionStart, lyricsTextarea.selectionEnd);
        if (selected) internalClipboardText = selected;
        flushTypingHistorySnapshot();
        setTimeout(() => pushLyricsHistory(), 0);
    });
    lyricsTextarea?.addEventListener('paste', () => {
        flushTypingHistorySnapshot();
        setTimeout(() => pushLyricsHistory(), 0);
    });
    lyricsTextarea?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            flushTypingHistorySnapshot();
        }
    });
    lyricsTextarea?.addEventListener('keyup', () => handleLyricsUpdate(false));
    lyricsTextarea?.addEventListener('click', () => handleLyricsUpdate(false));
    window.addEventListener('resize', () => renderLiveSlidesPreview(true));
    handleLyricsUpdate();
    initLyricsHistory();

    // 4. Mostrar/ocultar Letra vs Canciones del Mix (y guía en el modal) según Tipo de Canción
    const modalGuideTitle  = document.getElementById('songFormatGuideModalLabel');
    const modalLyricsGuide = document.getElementById('modalLyricsGuide');
    const modalNoteGuide   = document.getElementById('modalNoteGuide');
    const modalMixGuide    = document.getElementById('modalMixGuide');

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
        }

        modalLyricsGuide?.classList.toggle('d-none', mixMode || noteMode);
        modalNoteGuide?.classList.toggle('d-none', mixMode || !noteMode);
        modalMixGuide?.classList.toggle('d-none', !mixMode);
        if (modalGuideTitle) {
            if (mixMode) {
                modalGuideTitle.innerHTML = '<i class="bi bi-lightbulb-fill me-2 text-primary"></i>Cómo armar y formatear un Mix correctamente';
            } else if (noteMode) {
                modalGuideTitle.innerHTML = '<i class="bi bi-sticky-fill me-2 text-primary"></i>Cómo escribir correctamente una Nota';
            } else {
                modalGuideTitle.innerHTML = '<i class="bi bi-lightbulb-fill me-2 text-primary"></i>Cómo escribir correctamente las diapositivas';
            }
        }

        hideEditorContextMenu();
        hideMixAddSlideMenu();
        activeSlideEditor = null;
        activeMixEditor   = null;

        mixList.querySelectorAll('input[name^="mix_item_"], textarea[name^="mix_item_"]').forEach(el => {
            el.disabled = !mixMode;
        });

        renderLiveSlidesPreview(true);
        initLyricsHistory();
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
            infoEl.textContent = '';
        }
    }

    function renderMixList(focusLastField = null, options = {}) {
        mixList.innerHTML = '';
        mixCountBadge.textContent = mixItems.length;
        const mixMode = isMixSelected();
        activeMixEditor = null;

        if (mixItems.length === 0) {
            mixList.innerHTML = `
                <div class="border rounded-3 text-center text-muted small py-4 px-3">
                    <i class="bi bi-collection-play d-block fs-4 mb-1 opacity-50"></i>
                    Aún no has agregado alabanzas a este Mix. Elige una existente arriba o presiona <strong>Alabanza nueva</strong>.
                </div>`;
            if (!options.skipPreviewRender) {
                renderLiveSlidesPreview(true, { skipAutoScroll: Boolean(options.skipAutoScroll) });
            }
            return;
        }

        mixItems.forEach((item, index) => {
            const isExisting = Number(item.id || 0) > 0;
            const card = document.createElement('div');
            card.className = 'card border hm-mix-card';
            card.dataset.index = String(index);

            const originBadge = isExisting
                ? `<span class="hm-code-badge">${escapeHtml(item.codigo || '')}</span>
                   <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle fw-normal">Solo para este Mix</span>`
                : `<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-normal">Nueva · Solo Mix</span>`;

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
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <button type="button" class="hm-mini-round btn-up" ${index === 0 ? 'disabled' : ''} title="Subir alabanza" aria-label="Subir alabanza">
                            <i class="bi bi-arrow-up"></i>
                        </button>
                        <button type="button" class="hm-mini-round btn-down" ${index === mixItems.length - 1 ? 'disabled' : ''} title="Bajar alabanza" aria-label="Bajar alabanza">
                            <i class="bi bi-arrow-down"></i>
                        </button>
                        <button type="button" class="hm-mini-round hm-back-btn-danger btn-remove" title="Quitar del Mix" aria-label="Quitar del Mix">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <input type="hidden" name="mix_item_song_id[]" value="${isExisting ? Number(item.id) : ''}" ${mixMode ? '' : 'disabled'}>
                    <div class="mb-2">
                        <input type="text"
                               class="form-control form-control-sm fw-semibold mix-item-title-input"
                               name="mix_item_title[]"
                               maxlength="200"
                               required
                               placeholder="Nombre de la alabanza *"
                               aria-label="Nombre de la alabanza"
                               value="${escapeHtml(item.titulo || '')}"
                               ${mixMode ? '' : 'disabled'}>
                    </div>
                    <div>
                        <textarea class="form-control font-monospace mix-item-content-input"
                                  name="mix_item_content[]"
                                  rows="8"
                                  required
                                  aria-label="Letra de la alabanza"
                                  placeholder="[VERSO 1]&#10;Escribe la letra de esta alabanza...&#10;&#10;[CORO]&#10;/Santo, Santo, Santo/"
                                  ${mixMode ? '' : 'disabled'}>${escapeHtml(item.contenido || '')}</textarea>
                        <div class="mix-item-limit-info small text-muted mt-1"></div>
                    </div>
                </div>
            `;

            const titleInput    = card.querySelector('.mix-item-title-input');
            const contentInput  = card.querySelector('.mix-item-content-input');
            const limitInfoEl   = card.querySelector('.mix-item-limit-info');

            titleInput.addEventListener('input', () => {
                mixItems[index].titulo = titleInput.value;
                renderLiveSlidesPreview(false);
                scheduleTypingHistorySnapshot();
            });

            contentInput.addEventListener('focus', () => {
                activeSlideEditor = null;
                activeMixEditor = { el: contentInput, mixIndex: index, limitInfoEl };
                lastFormatSource = 'mix-textarea';
                highlightActivePreviewSlide();
            });

            contentInput.addEventListener('contextmenu', (e) => {
                if (!isDesktopPreviewLayout()) return;
                activeSlideEditor = null;
                activeMixEditor = { el: contentInput, mixIndex: index, limitInfoEl };
                lastFormatSource = 'mix-textarea';
                showEditorContextMenu(e);
            });

            contentInput.addEventListener('input', () => {
                mixItems[index].contenido = contentInput.value;
                updateMixTextareaLimitInfo(contentInput, limitInfoEl);
                renderLiveSlidesPreview(false);
                scheduleTypingHistorySnapshot();
            });

            contentInput.addEventListener('copy', () => {
                const selected = contentInput.value.slice(contentInput.selectionStart, contentInput.selectionEnd);
                if (selected) internalClipboardText = selected;
            });

            contentInput.addEventListener('cut', () => {
                const selected = contentInput.value.slice(contentInput.selectionStart, contentInput.selectionEnd);
                if (selected) internalClipboardText = selected;
                flushTypingHistorySnapshot();
                setTimeout(() => pushLyricsHistory(), 0);
            });

            contentInput.addEventListener('paste', () => {
                flushTypingHistorySnapshot();
                setTimeout(() => pushLyricsHistory(), 0);
            });

            contentInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    flushTypingHistorySnapshot();
                }
            });

            contentInput.addEventListener('keyup', () => highlightActivePreviewSlide());
            contentInput.addEventListener('click', () => highlightActivePreviewSlide());

            updateMixTextareaLimitInfo(contentInput, limitInfoEl);

            card.querySelector('.btn-up').addEventListener('click', () => {
                flushTypingHistorySnapshot();
                [mixItems[index - 1], mixItems[index]] = [mixItems[index], mixItems[index - 1]];
                renderMixList();
                pushLyricsHistory();
            });

            card.querySelector('.btn-down').addEventListener('click', () => {
                flushTypingHistorySnapshot();
                [mixItems[index + 1], mixItems[index]] = [mixItems[index], mixItems[index + 1]];
                renderMixList();
                pushLyricsHistory();
            });

            card.querySelector('.btn-remove').addEventListener('click', () => {
                flushTypingHistorySnapshot();
                mixItems.splice(index, 1);
                renderMixList();
                pushLyricsHistory();
            });

            mixList.appendChild(card);

            if (index === mixItems.length - 1 && focusLastField) {
                const targetEl = focusLastField === 'title' ? titleInput : contentInput;
                setTimeout(() => targetEl?.focus(), 30);
            }
        });

        if (!options.skipPreviewRender) {
            renderLiveSlidesPreview(true, { skipAutoScroll: Boolean(options.skipAutoScroll) });
        }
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
                window.hmToast?.(data.error || 'No se pudo cargar la letra de la alabanza seleccionada.', 'danger');
                return;
            }

            flushTypingHistorySnapshot();
            mixItems.push({
                id: Number(data.song.id),
                codigo: data.song.codigo || option.dataset.codigo || '',
                titulo: data.song.titulo || option.dataset.titulo || '',
                tono: data.song.tono || option.dataset.tono || '',
                contenido: data.song.contenido || '',
            });

            resetMixSearchControls();
            mixSelector.value = '';
            renderMixList('content');
            pushLyricsHistory();
        } catch {
            window.hmToast?.('Error de conexión al cargar la alabanza seleccionada.', 'danger');
        } finally {
            btnAddMixSong.disabled = false;
            btnAddMixSong.innerHTML = originalHtml;
        }
    });

    // Buscador con filtro por campo (igual al listado de canciones) para agregar alabanzas al Mix
    const SEARCH_LYRICS_URL = <?= json_encode($baseUrl . '/songs/search-lyrics', $jsonFlags) ?>;
    const normalizeMixSearchText = (str) => String(str || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    const MIX_SEARCH_PLACEHOLDERS = {
        '':       'Buscar por código, título, tono, autor, tópico o tipo...',
        code:     'Buscar por código...',
        title:    'Buscar por título...',
        tone:     'Buscar por tono...',
        author:   'Buscar por autor o intérprete...',
        topic:    'Buscar por tópico...',
        type:     'Buscar por tipo de canción...',
        content:  'Buscar frase o palabra dentro de las diapositivas...',
    };

    const MIX_SELECTABLE_FIELDS = {
        tone:   'Todos los tonos',
        type:   'Todos los tipos',
        author: 'Todos los autores',
        topic:  'Todos los tópicos',
    };

    const mixFieldOptionMaps = {
        tone:   new Map(),
        type:   new Map(),
        author: new Map(),
        topic:  new Map(),
    };

    const allMixSelectorGroups = mixSelector
        ? Array.from(mixSelector.querySelectorAll('optgroup')).map(group => ({
            label: group.label,
            options: Array.from(group.querySelectorAll('option')).map(opt => {
                const codigo     = opt.dataset.codigo || '';
                const titulo     = opt.dataset.titulo || '';
                const tono       = (opt.dataset.tono || '').trim();
                const autores    = (opt.dataset.autores || '').trim();
                const tipo       = (opt.dataset.tipo || '').trim();
                const topicVals  = (opt.dataset.tagsList || '').split('||').map(s => s.trim()).filter(Boolean);
                const authorVals = autores.split(',').map(s => s.trim()).filter(Boolean);

                const normCode   = normalizeMixSearchText(codigo);
                const normTitle  = normalizeMixSearchText(titulo);
                const normTone   = normalizeMixSearchText(tono);
                const normAuthor = normalizeMixSearchText(autores);
                const normTopic  = normalizeMixSearchText(topicVals.join(' '));
                const normType   = normalizeMixSearchText(tipo);

                const toneSet   = new Set();
                const typeSet   = new Set();
                const authorSet = new Set();
                const topicSet  = new Set();

                if (tono) {
                    toneSet.add(normTone);
                    if (!mixFieldOptionMaps.tone.has(normTone)) mixFieldOptionMaps.tone.set(normTone, tono);
                }
                if (tipo) {
                    typeSet.add(normType);
                    if (!mixFieldOptionMaps.type.has(normType)) mixFieldOptionMaps.type.set(normType, tipo);
                }
                authorVals.forEach(a => {
                    const n = normalizeMixSearchText(a);
                    if (!n) return;
                    authorSet.add(n);
                    if (!mixFieldOptionMaps.author.has(n)) mixFieldOptionMaps.author.set(n, a);
                });
                topicVals.forEach(t => {
                    const n = normalizeMixSearchText(t);
                    if (!n) return;
                    topicSet.add(n);
                    if (!mixFieldOptionMaps.topic.has(n)) mixFieldOptionMaps.topic.set(n, t);
                });

                return {
                    value: opt.value,
                    text: opt.textContent.trim(),
                    codigo,
                    titulo,
                    tono,
                    normCode,
                    normTitle,
                    normTone,
                    normAuthor,
                    normTopic,
                    normType,
                    normAll: [normCode, normTitle, normTone, normAuthor, normTopic, normType].join(' '),
                    fieldItems: { tone: toneSet, type: typeSet, author: authorSet, topic: topicSet },
                };
            }),
        }))
        : [];

    let mixContentMatchedIds = null;
    let mixLyricsSearchTimer = null;
    let mixLyricsAbortCtrl   = null;

    function setMixContentStatus(text, toneClass = 'text-muted') {
        if (!mixSearchContentStatus) return;
        if (!text) {
            mixSearchContentStatus.textContent = '';
            mixSearchContentStatus.className   = 'small text-muted mt-1 mb-0 d-none';
            return;
        }
        mixSearchContentStatus.textContent = text;
        mixSearchContentStatus.className   = `small ${toneClass} mt-1 mb-0`;
    }

    function resetMixContentSearchState() {
        clearTimeout(mixLyricsSearchTimer);
        if (mixLyricsAbortCtrl) {
            mixLyricsAbortCtrl.abort();
            mixLyricsAbortCtrl = null;
        }
        mixContentMatchedIds = null;
        setMixContentStatus('');
    }

    function populateMixSearchValueSelect(field) {
        if (!mixSongSearchValueSelect) return;
        if (!Object.prototype.hasOwnProperty.call(MIX_SELECTABLE_FIELDS, field)) {
            mixSongSearchValueSelect.innerHTML = '';
            mixSongSearchValueSelect.value = '';
            mixSongSearchValueSelect.classList.add('d-none');
            mixSongSearch?.classList.remove('d-none');
            return;
        }

        const options = Array.from(mixFieldOptionMaps[field].entries())
            .sort((a, b) => a[1].localeCompare(b[1], 'es', { sensitivity: 'base', numeric: true }));

        mixSongSearchValueSelect.innerHTML = '';
        const defOpt = document.createElement('option');
        defOpt.value = '';
        defOpt.textContent = MIX_SELECTABLE_FIELDS[field];
        mixSongSearchValueSelect.appendChild(defOpt);

        options.forEach(([normKey, label]) => {
            const opt = document.createElement('option');
            opt.value = normKey;
            opt.textContent = field === 'topic' ? `#${label}` : label;
            mixSongSearchValueSelect.appendChild(opt);
        });

        if (mixSongSearch) {
            mixSongSearch.value = '';
            mixSongSearch.classList.add('d-none');
        }
        mixSongSearchValueSelect.value = '';
        mixSongSearchValueSelect.classList.remove('d-none');
    }

    function getMixOptionFieldText(item, field) {
        switch (field) {
            case 'code':   return item.normCode || '';
            case 'title':  return item.normTitle || '';
            case 'tone':   return item.normTone || '';
            case 'author': return item.normAuthor || '';
            case 'topic':  return item.normTopic || '';
            case 'type':   return item.normType || '';
            default:       return item.normAll || '';
        }
    }

    function filterMixSongSelector() {
        if (!mixSelector) return;
        const field       = mixSongSearchField?.value || '';
        const normQuery   = normalizeMixSearchText((mixSongSearch?.value || '').trim());
        const selectedOpt = (mixSongSearchValueSelect && !mixSongSearchValueSelect.classList.contains('d-none'))
            ? (mixSongSearchValueSelect.value || '')
            : '';
        const hasActiveFilter = field === 'content'
            ? mixContentMatchedIds !== null
            : (normQuery !== '' || selectedOpt !== '');

        const prevVal = mixSelector.value;
        mixSelector.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = hasActiveFilter ? 'Resultados...' : 'Selecciona una alabanza...';
        mixSelector.appendChild(placeholder);

        let matchCount = 0;
        let firstMatchVal = '';

        allMixSelectorGroups.forEach(group => {
            const matching = group.options.filter(o => {
                if (field === 'content') {
                    return mixContentMatchedIds === null || mixContentMatchedIds.has(String(o.value));
                }
                if (selectedOpt !== '' && Object.prototype.hasOwnProperty.call(MIX_SELECTABLE_FIELDS, field)) {
                    const itemSet = o.fieldItems?.[field];
                    if (!itemSet || !itemSet.has(selectedOpt)) return false;
                }
                if (normQuery !== '') {
                    return getMixOptionFieldText(o, field).includes(normQuery);
                }
                return true;
            });

            if (matching.length === 0) return;

            const optgroup = document.createElement('optgroup');
            optgroup.label = group.label;
            matching.forEach(o => {
                const opt = document.createElement('option');
                opt.value = o.value;
                opt.textContent = (field === 'content' && mixContentMatchedIds !== null) ? `${o.text} · (en slide)` : o.text;
                opt.dataset.codigo = o.codigo;
                opt.dataset.titulo = o.titulo;
                opt.dataset.tono = o.tono;
                optgroup.appendChild(opt);
                if (!firstMatchVal) firstMatchVal = o.value;
                matchCount++;
            });
            mixSelector.appendChild(optgroup);
        });

        if (hasActiveFilter && matchCount === 0) {
            placeholder.textContent = 'Sin coincidencias...';
            mixSelector.value = '';
        } else if (hasActiveFilter && firstMatchVal) {
            mixSelector.value = firstMatchVal;
        } else if (prevVal && Array.from(mixSelector.options).some(o => o.value === prevVal)) {
            mixSelector.value = prevVal;
        } else {
            mixSelector.value = '';
        }
    }

    async function runMixContentSearch(rawQuery) {
        const q = String(rawQuery || '').trim();
        if (mixLyricsAbortCtrl) {
            mixLyricsAbortCtrl.abort();
            mixLyricsAbortCtrl = null;
        }
        if (q === '') {
            mixContentMatchedIds = null;
            setMixContentStatus('');
            filterMixSongSelector();
            return;
        }
        if (q.length < 2) {
            mixContentMatchedIds = null;
            setMixContentStatus('Escribe al menos 2 caracteres para buscar dentro de las diapositivas.', 'text-warning-emphasis');
            filterMixSongSelector();
            return;
        }

        setMixContentStatus('Buscando dentro de las diapositivas...', 'text-muted');
        mixLyricsAbortCtrl = new AbortController();

        try {
            const res = await fetch(`${SEARCH_LYRICS_URL}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' },
                signal: mixLyricsAbortCtrl.signal,
            });
            const data = await res.json();
            if ((mixSongSearchField?.value || '') !== 'content' || (mixSongSearch?.value || '').trim() !== q) return;

            const ids = Array.isArray(data.ids) ? data.ids.map(String) : [];
            mixContentMatchedIds = new Set(ids);
            setMixContentStatus(
                ids.length === 1
                    ? `1 coincidencia en diapositivas para "${q}".`
                    : `${ids.length} coincidencias en diapositivas para "${q}".`,
                'text-primary-emphasis fw-medium'
            );
            filterMixSongSelector();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            setMixContentStatus('No se pudo completar la búsqueda en diapositivas.', 'text-danger');
        }
    }

    function handleMixSearchChange(immediate = false) {
        const field = mixSongSearchField?.value || '';
        if (field === 'content') {
            clearTimeout(mixLyricsSearchTimer);
            const q = (mixSongSearch?.value || '').trim();
            if (immediate || q.length < 2) {
                runMixContentSearch(q);
            } else {
                mixLyricsSearchTimer = setTimeout(() => runMixContentSearch(q), 260);
            }
        } else {
            resetMixContentSearchState();
            filterMixSongSelector();
        }
    }

    function resetMixSearchControls() {
        resetMixContentSearchState();
        if (mixSongSearchField) mixSongSearchField.value = '';
        if (mixSongSearch) {
            mixSongSearch.value = '';
            mixSongSearch.placeholder = MIX_SEARCH_PLACEHOLDERS[''];
        }
        populateMixSearchValueSelect('');
        filterMixSongSelector();
    }

    mixSongSearchField?.addEventListener('change', () => {
        const field = mixSongSearchField.value || '';
        if (mixSongSearch) {
            mixSongSearch.placeholder = MIX_SEARCH_PLACEHOLDERS[field] || MIX_SEARCH_PLACEHOLDERS[''];
        }
        populateMixSearchValueSelect(field);
        handleMixSearchChange(true);
        if (Object.prototype.hasOwnProperty.call(MIX_SELECTABLE_FIELDS, field)) {
            mixSongSearchValueSelect?.focus();
        } else {
            mixSongSearch?.focus();
        }
    });

    mixSongSearchValueSelect?.addEventListener('change', () => filterMixSongSelector());
    mixSongSearch?.addEventListener('input', () => handleMixSearchChange(false));

    mixSongSearch?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if ((mixSongSearchField?.value || '') === 'content' && mixContentMatchedIds === null) {
                handleMixSearchChange(true);
            } else if (mixSelector?.value) {
                btnAddMixSong?.click();
            }
        }
    });

    btnAddCustomMixSong?.addEventListener('click', () => {
        flushTypingHistorySnapshot();
        mixItems.push({
            id: 0,
            codigo: '',
            titulo: '',
            tono: '',
            contenido: '',
        });
        renderMixList('title');
        pushLyricsHistory();
    });

    renderMixList();
    syncTypeMode();
    initLyricsHistory();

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
            const favLabel = isFav ? 'Quitar de favoritos' : 'Agregar a favoritos';
            btnToggleSongFavorite.classList.toggle('is-favorite', isFav);
            btnToggleSongFavorite.setAttribute('aria-pressed', isFav ? 'true' : 'false');
            btnToggleSongFavorite.title = favLabel;
            btnToggleSongFavorite.setAttribute('aria-label', favLabel);
            const icon = btnToggleSongFavorite.querySelector('i');
            if (icon) {
                icon.className = isFav ? 'bi bi-heart-fill' : 'bi bi-heart';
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
            const songChurchId = document.getElementById('song_id_iglesia')?.value || '';
            if (songChurchId) formData.append('id_iglesia', songChurchId);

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
            const songChurchId = document.getElementById('song_id_iglesia')?.value || '';
            if (songChurchId) formData.append('id_iglesia', songChurchId);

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

    const publicDomainToggle = document.getElementById('dominio_publico');
    const copyrightFieldWrap = document.getElementById('copyrightFieldWrap');
    const ccliSongFieldWrap  = document.getElementById('ccliSongFieldWrap');
    function syncPublicDomainFields() {
        const isPd = !!(publicDomainToggle && publicDomainToggle.checked);
        copyrightFieldWrap?.classList.toggle('opacity-50', isPd);
        ccliSongFieldWrap?.classList.toggle('opacity-50', isPd);
    }
    publicDomainToggle?.addEventListener('change', syncPublicDomainFields);
    syncPublicDomainFields();

    // Importador rápido de letras (.txt / texto pegado)
    const importerModalEl     = document.getElementById('lyricsImporterModal');
    const importerFileInput   = document.getElementById('importerFileInput');
    const importerRawText     = document.getElementById('importerRawText');
    const importerDetectEl    = document.getElementById('importerDetectTitles');
    const importerWrapEl      = document.getElementById('importerWrapLines');
    const importerLinesSel    = document.getElementById('importerLinesPerSlide');
    const importerPreviewCnt  = document.getElementById('importerPreviewCount');
    const btnApplyImport      = document.getElementById('btnApplyLyricsImport');

    function wrapSingleLine(line, limit) {
        if (!limit || limit <= 0) return [line];
        if (Array.from(stripChordsForLen(line)).length <= limit) return [line];
        const words = line.split(/\s+/).filter(Boolean);
        const out = [];
        let current = '';
        for (const word of words) {
            const candidate = current ? `${current} ${word}` : word;
            if (current && Array.from(stripChordsForLen(candidate)).length > limit) {
                out.push(current);
                current = word;
            } else {
                current = candidate;
            }
        }
        if (current) out.push(current);
        return out.length ? out : [line];
    }

    function formatImportedLyrics(rawText, opts) {
        const normalized = String(rawText || '').replace(/\r\n|\r/g, '\n').trim();
        if (!normalized) return '';
        const detectTitles = Boolean(opts.detectTitles);
        const wrapLimit = opts.wrapLines ? (maxCharsPerLine > 0 ? maxCharsPerLine : 45) : 0;
        const linesPerSlide = Number(opts.linesPerSlide || 0);
        const sectionRe = /^(?:\[)?\s*(coro|estrofa|verso|puente|pre[- ]?coro|intro|introducci[oó]n|final|outro|interludio|refr[aá]n|coda|tag|solo|declamado)(?:\s+[0-9ivxIVX]+)?\s*(?:\]|[:.\-])?\s*$/i;

        const rawParagraphs = normalized.split(/\n\s*\n+/);
        const slides = [];

        for (const para of rawParagraphs) {
            const rawLines = para.split('\n').map(l => l.trim()).filter(Boolean);
            if (!rawLines.length) continue;

            let header = '';
            const bodyLines = [];
            rawLines.forEach((line, idx) => {
                if (idx === 0 && /^\[.+\]$/.test(line)) {
                    header = line;
                    return;
                }
                if (detectTitles && sectionRe.test(line)) {
                    if (bodyLines.length > 0) {
                        slides.push({ header, lines: [...bodyLines] });
                        bodyLines.length = 0;
                    }
                    const cleanHeader = line.replace(/^[\[]|[\]:.\-]+$/g, '').trim().toUpperCase();
                    header = `[${cleanHeader}]`;
                    return;
                }
                const wrapped = wrapLimit > 0 ? wrapSingleLine(line, wrapLimit) : [line];
                wrapped.forEach(w => bodyLines.push(w));
            });

            if (bodyLines.length > 0 || header) {
                slides.push({ header, lines: bodyLines });
            }
        }

        const finalBlocks = [];
        for (const sl of slides) {
            if (linesPerSlide > 0 && sl.lines.length > linesPerSlide) {
                for (let i = 0; i < sl.lines.length; i += linesPerSlide) {
                    const chunk = sl.lines.slice(i, i + linesPerSlide);
                    const blockLines = (i === 0 && sl.header) ? [sl.header, ...chunk] : chunk;
                    finalBlocks.push(blockLines.join('\n'));
                }
            } else {
                const blockLines = sl.header ? [sl.header, ...sl.lines] : sl.lines;
                if (blockLines.length) finalBlocks.push(blockLines.join('\n'));
            }
        }

        return finalBlocks.join('\n\n');
    }

    function updateImporterPreviewCount() {
        if (!importerPreviewCnt || !importerRawText) return;
        const formatted = formatImportedLyrics(importerRawText.value, {
            detectTitles: importerDetectEl?.checked ?? true,
            wrapLines: importerWrapEl?.checked ?? true,
            linesPerSlide: Number(importerLinesSel?.value || 0),
        });
        const count = formatted ? formatted.split(/\n\s*\n+/).filter(Boolean).length : 0;
        importerPreviewCnt.textContent = count === 1 ? '1 diapositiva estimada' : `${count} diapositivas estimadas`;
    }

    importerFileInput?.addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => {
            if (importerRawText) {
                importerRawText.value = String(reader.result || '');
                updateImporterPreviewCount();
            }
        };
        reader.readAsText(file, 'UTF-8');
        e.target.value = '';
    });

    importerRawText?.addEventListener('input', updateImporterPreviewCount);
    importerDetectEl?.addEventListener('change', updateImporterPreviewCount);
    importerWrapEl?.addEventListener('change', updateImporterPreviewCount);
    importerLinesSel?.addEventListener('change', updateImporterPreviewCount);

    btnApplyImport?.addEventListener('click', () => {
        if (!lyricsTextarea || !importerRawText) return;
        const formatted = formatImportedLyrics(importerRawText.value, {
            detectTitles: importerDetectEl?.checked ?? true,
            wrapLines: importerWrapEl?.checked ?? true,
            linesPerSlide: Number(importerLinesSel?.value || 0),
        });
        if (!formatted) return;

        const modeAppend = document.getElementById('importerModeAppend')?.checked;
        if (modeAppend && lyricsTextarea.value.trim() !== '') {
            lyricsTextarea.value = lyricsTextarea.value.trimEnd() + '\n\n' + formatted;
        } else {
            lyricsTextarea.value = formatted;
        }
        handleLyricsUpdate(false);
        pushLyricsHistory();
        importerRawText.value = '';
        updateImporterPreviewCount();
        if (importerModalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(importerModalEl).hide();
        }
    });
})();
</script>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/main.php';
